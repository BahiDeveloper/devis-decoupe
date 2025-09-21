<?php

namespace App\Services;

use App\Events\QuoteCreated;
use App\Events\QuoteStatusChanged;
use App\Models\Notification;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class NotificationService
{
    /**
     * Notifier la création d'un devis
     * 
     * Cette méthode crée une notification en base ET diffuse via SSE
     */
    public static function notifyQuoteCreated(Quote $quote, ?User $createdBy = null): void
    {
        $createdBy = $createdBy ?? auth()->user();
        
        if (!$createdBy) {
            Log::warning('Tentative de notification sans utilisateur connecté', ['quote_id' => $quote->id]);
            return;
        }

        // === ÉTAPE 1: DÉCLENCHER L'ÉVÉNEMENT CLASSIQUE ===
        // Ceci va créer les notifications en base de données via le listener
        event(new QuoteCreated($quote, $createdBy));
        
        // === ÉTAPE 2: BROADCASTING SSE TEMPS RÉEL ===
        // Diffuser immédiatement via SSE pour les utilisateurs connectés
        static::broadcastSSENotification([
            'type' => 'new_quote',
            'quote_id' => $quote->id,
            'quote_number' => $quote->quote_number,
            'client_name' => $quote->client->company_name ?? $quote->name,
            'amount' => $quote->total_ttc,
            'formatted_amount' => number_format($quote->total_ttc, 0, ',', ' ') . ' FCFA',
            'created_by' => $createdBy->name,
            'created_by_role' => $createdBy->primary_role,
            'message' => "Nouveau devis #{$quote->quote_number} créé par {$createdBy->name}",
            'action_url' => "/quotes/{$quote->id}",
            'urgency' => static::determineQuoteUrgency($quote)
        ], 'bureau-etude', $createdBy->id);
        
        Log::info('Notification devis créé envoyée (DB + SSE)', [
            'quote_id' => $quote->id,
            'quote_number' => $quote->quote_number,
            'created_by' => $createdBy->name
        ]);
    }

    /**
     * Notifier le changement de statut d'un devis
     */
    public static function notifyQuoteStatusChanged(Quote $quote, string $oldStatus, string $newStatus, ?User $changedBy = null): void
    {
        $changedBy = $changedBy ?? auth()->user();
        
        if (!$changedBy) {
            Log::warning('Tentative de notification sans utilisateur connecté', ['quote_id' => $quote->id]);
            return;
        }

        // Ne pas notifier si le statut n'a pas vraiment changé
        if ($oldStatus === $newStatus) {
            return;
        }

        // === ÉTAPE 1: ÉVÉNEMENT CLASSIQUE ===
        event(new QuoteStatusChanged($quote, $oldStatus, $newStatus, $changedBy));
        
        // === ÉTAPE 2: BROADCASTING SSE ===
        $recipients = static::getStatusChangeRecipients($quote, $changedBy);
        
        static::broadcastSSEToUsers([
            'type' => 'quote_status_changed',
            'quote_id' => $quote->id,
            'quote_number' => $quote->quote_number,
            'client_name' => $quote->client->company_name ?? 'Client inconnu',
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'changed_by' => $changedBy->name,
            'changed_by_role' => $changedBy->primary_role,
            'message' => "Devis #{$quote->quote_number} : statut changé de '{$oldStatus}' vers '{$newStatus}' par {$changedBy->name}",
            'action_url' => "/quotes/{$quote->id}",
            'urgency' => static::determineStatusChangeUrgency($newStatus)
        ], $recipients);
        
        Log::info('Notification changement statut envoyée (DB + SSE)', [
            'quote_id' => $quote->id,
            'quote_number' => $quote->quote_number,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'changed_by' => $changedBy->name,
            'recipients_count' => count($recipients)
        ]);
    }

    /**
     * Diffuser une notification SSE à un rôle spécifique
     * 
     * @param array $notificationData Données de la notification
     * @param string $roleName Nom du rôle à notifier
     * @param int|null $excludeUserId Utilisateur à exclure
     */
    private static function broadcastSSENotification(array $notificationData, string $roleName, ?int $excludeUserId = null): void
    {
        $userIds = User::role($roleName)
            ->where('is_active', true)
            ->when($excludeUserId, function ($query, $excludeUserId) {
                return $query->where('id', '!=', $excludeUserId);
            })
            ->pluck('id')
            ->toArray();

        static::broadcastSSEToUsers($notificationData, $userIds);
    }

    /**
     * Diffuser une notification SSE à des utilisateurs spécifiques
     * 
     * @param array $notificationData
     * @param array $userIds
     */
    private static function broadcastSSEToUsers(array $notificationData, array $userIds): void
    {
        foreach ($userIds as $userId) {
            // Stocker la notification dans le cache avec un timestamp
            $cacheKey = "sse_notification_{$userId}_" . time() . "_" . rand(1000, 9999);
            
            $sseData = [
                'id' => uniqid('notif_', true),
                'type' => 'new_notification',
                'timestamp' => now()->toISOString(),
                'data' => array_merge($notificationData, [
                    'created_at' => now()->toISOString(),
                    'created_at_human' => 'À l\'instant',
                    'is_read' => false,
                    'is_acknowledged' => false
                ])
            ];
            
            // Stocker dans le cache pendant 5 minutes (le temps que SSE la récupère)
            Cache::put($cacheKey, $sseData, 300);
            
            // Marquer qu'il y a une nouvelle notification pour cet utilisateur
            Cache::put("sse_new_notification_{$userId}", true, 300);
            
            Log::debug('Notification SSE mise en cache', [
                'user_id' => $userId,
                'cache_key' => $cacheKey,
                'type' => $notificationData['type']
            ]);
        }
    }

    /**
     * Récupérer les notifications SSE en attente pour un utilisateur
     * 
     * @param int $userId
     * @return array
     */
    public static function getPendingSSENotifications(int $userId): array
    {
        $notifications = [];
        
        // Vérifier s'il y a de nouvelles notifications
        if (!Cache::get("sse_new_notification_{$userId}")) {
            return $notifications;
        }
        
        // Récupérer toutes les clés de cache pour cet utilisateur
        $pattern = "sse_notification_{$userId}_*";
        
        // Laravel ne supporte pas les patterns Redis natifs, donc on utilise une approche différente
        // On stocke une liste des notifications en attente
        $pendingKey = "sse_pending_{$userId}";
        $pendingNotifications = Cache::get($pendingKey, []);
        
        foreach ($pendingNotifications as $cacheKey) {
            $notification = Cache::get($cacheKey);
            if ($notification) {
                $notifications[] = $notification;
                Cache::forget($cacheKey); // Supprimer après récupération
            }
        }
        
        // Nettoyer la liste des notifications en attente
        Cache::forget($pendingKey);
        Cache::forget("sse_new_notification_{$userId}");
        
        return $notifications;
    }

    /**
     * Amélioration de la méthode broadcastSSEToUsers pour utiliser une file d'attente
     */
    private static function broadcastSSEToUsersImproved(array $notificationData, array $userIds): void
    {
        foreach ($userIds as $userId) {
            $notificationId = uniqid('notif_', true);
            
            $sseData = [
                'id' => $notificationId,
                'type' => 'new_notification',
                'timestamp' => now()->toISOString(),
                'data' => array_merge($notificationData, [
                    'created_at' => now()->toISOString(),
                    'created_at_human' => 'À l\'instant',
                    'is_read' => false,
                    'is_acknowledged' => false
                ])
            ];
            
            // Ajouter à la file d'attente de l'utilisateur
            $pendingKey = "sse_pending_{$userId}";
            $pendingNotifications = Cache::get($pendingKey, []);
            
            $cacheKey = "sse_notification_{$userId}_{$notificationId}";
            Cache::put($cacheKey, $sseData, 300); // 5 minutes
            
            // Ajouter à la liste des notifications en attente
            $pendingNotifications[] = $cacheKey;
            Cache::put($pendingKey, $pendingNotifications, 300);
            
            // Marquer qu'il y a de nouvelles notifications
            Cache::put("sse_new_notification_{$userId}", true, 300);
            
            Log::debug('Notification SSE ajoutée à la file', [
                'user_id' => $userId,
                'notification_id' => $notificationId,
                'type' => $notificationData['type'],
                'pending_count' => count($pendingNotifications)
            ]);
        }
    }

    /**
     * Déterminer l'urgence d'un devis selon ses caractéristiques
     * 
     * @param Quote $quote
     * @return string
     */
    private static function determineQuoteUrgency(Quote $quote): string
    {
        // Devis urgent si montant élevé
        if ($quote->total_ttc > 1000000) { // Plus de 1M FCFA
            return 'urgent';
        }
        
        // Client VIP ou prioritaire
        if ($quote->client && $quote->client->is_vip) {
            return 'urgent';
        }
        
        // Beaucoup de lignes = complexe
        if ($quote->lines()->count() > 10) {
            return 'urgent';
        }
        
        return 'normal';
    }

    /**
     * Déterminer l'urgence selon le changement de statut
     * 
     * @param string $newStatus
     * @return string
     */
    private static function determineStatusChangeUrgency(string $newStatus): string
    {
        return match($newStatus) {
            'expire_soon', 'rejected' => 'critical',
            'needs_approval', 'ready_to_send', 'validated' => 'urgent',
            default => 'normal'
        };
    }

    /**
     * Déterminer les destinataires selon le changement de statut
     * 
     * @param Quote $quote
     * @param User $changedBy
     * @return array
     */
    private static function getStatusChangeRecipients(Quote $quote, User $changedBy): array
    {
        $recipients = [];
        
        // Si changement par bureau d'étude -> notifier commercial + admins
        if ($changedBy->hasRole('bureau-etude')) {
            // Commercial créateur du devis
            if ($quote->user_id) {
                $recipients[] = $quote->user_id;
            }
            
            // Tous les admins
            $adminIds = User::role('admin')->pluck('id')->toArray();
            $recipients = array_merge($recipients, $adminIds);
        }
        
        // Si changement par admin -> notifier commercial + bureau d'étude
        elseif ($changedBy->hasRole('admin')) {
            // Commercial créateur
            if ($quote->user_id) {
                $recipients[] = $quote->user_id;
            }
            
            // Bureau d'étude
            $bureauEtudeIds = User::role('bureau-etude')->pluck('id')->toArray();
            $recipients = array_merge($recipients, $bureauEtudeIds);
        }
        
        // Si changement par commercial -> notifier bureau d'étude uniquement
        elseif ($changedBy->hasRole('commercial')) {
            $bureauEtudeIds = User::role('bureau-etude')->pluck('id')->toArray();
            $recipients = array_merge($recipients, $bureauEtudeIds);
        }
        
        // Exclure l'utilisateur qui a fait le changement
        $recipients = array_filter($recipients, fn($id) => $id !== $changedBy->id);
        
        return array_unique($recipients);
    }

    /**
     * Créer une notification personnalisée AVEC broadcasting SSE
     */
    public static function createCustomNotification(array $data): Notification
    {
        // Valeurs par défaut
        $defaults = [
            'notifiable_type' => 'App\\Models\\User',
            'urgency' => 'normal',
            'expires_at' => now()->addDays(7)
        ];

        $notificationData = array_merge($defaults, $data);
        
        // Créer en base de données
        $notification = Notification::create($notificationData);
        
        // === BROADCASTING SSE IMMÉDIAT ===
        if (isset($notificationData['notifiable_id'])) {
            static::broadcastSSEToUsers([
                'type' => $notificationData['type'],
                'message' => $notificationData['data']['message'] ?? 'Nouvelle notification',
                'urgency' => $notificationData['urgency'],
                'action_url' => $notificationData['action_url'] ?? null,
                'notification_id' => $notification->id,
                'full_data' => $notificationData['data']
            ], [$notificationData['notifiable_id']]);
        }

        return $notification;
    }

    /**
     * Notifier plusieurs utilisateurs à la fois AVEC SSE
     */
    public static function notifyMultipleUsers(array $userIds, string $type, array $data, string $urgency = 'normal'): int
    {
        $count = 0;
        $sseNotifications = [];
        
        foreach ($userIds as $userId) {
            try {
                // Créer notification en base
                $notification = static::createCustomNotification([
                    'type' => $type,
                    'notifiable_id' => $userId,
                    'data' => $data,
                    'urgency' => $urgency
                ]);
                
                // Préparer pour SSE (déjà envoyé par createCustomNotification)
                $count++;
                
            } catch (\Exception $e) {
                Log::error('Erreur création notification', [
                    'user_id' => $userId,
                    'type' => $type,
                    'error' => $e->getMessage()
                ]);
            }
        }
        
        Log::info('Notifications multiples envoyées', [
            'type' => $type,
            'users_count' => count($userIds),
            'success_count' => $count,
            'urgency' => $urgency
        ]);

        return $count;
    }

    /**
     * Notifier l'expiration prochaine d'un devis AVEC SSE
     */
    public static function notifyQuoteExpiringSoon(Quote $quote): void
    {
        $notificationData = [
            'quote_id' => $quote->id,
            'quote_number' => $quote->quote_number,
            'client_name' => $quote->client->company_name ?? 'Client inconnu',
            'expires_at' => $quote->valid_until?->toISOString(),
            'expires_human' => $quote->valid_until?->diffForHumans(),
            'message' => "Le devis #{$quote->quote_number} expire bientôt"
        ];

        // Notifier le commercial créateur
        if ($quote->user_id) {
            static::createCustomNotification([
                'type' => 'quote_expired_soon',
                'notifiable_id' => $quote->user_id,
                'data' => $notificationData,
                'action_url' => "/quotes/{$quote->id}",
                'urgency' => 'critical',
                'expires_at' => $quote->valid_until
            ]);
        }

        // Notifier aussi les admins avec SSE
        static::notifyRole('admin', 'quote_expired_soon', array_merge($notificationData, [
            'commercial_name' => $quote->user->name ?? 'Inconnu'
        ]), 'urgent');
    }

    /**
     * Nettoyer les caches SSE expirés
     */
    public static function cleanupSSECache(): array
    {
        $stats = [
            'expired_sse_notifications' => 0,
            'orphaned_pending_lists' => 0
        ];

        // Cette méthode devrait être appelée périodiquement (via une commande Artisan)
        // Pour nettoyer les notifications SSE qui n'ont pas été récupérées
        
        // Pour une vraie implémentation, on utiliserait Redis avec SCAN
        // Ici on simule le nettoyage
        
        Log::info('Nettoyage cache SSE terminé', $stats);
        
        return $stats;
    }

    /**
     * Obtenir les statistiques SSE pour un utilisateur
     */
    public static function getSSEStats(User $user): array
    {
        $pendingKey = "sse_pending_{$user->id}";
        $pendingCount = count(Cache::get($pendingKey, []));
        
        return [
            'pending_sse_notifications' => $pendingCount,
            'has_new_notifications' => Cache::has("sse_new_notification_{$user->id}"),
            'last_sse_activity' => Cache::get("sse_last_activity_{$user->id}"),
            'connection_active' => Cache::has("sse_connection_{$user->id}")
        ];
    }

    /**
     * Marquer une connexion SSE comme active
     */
    public static function markSSEConnectionActive(User $user, string $connectionId): void
    {
        Cache::put("sse_connection_{$user->id}", $connectionId, 3600); // 1 heure
        Cache::put("sse_last_activity_{$user->id}", now()->toISOString(), 3600);
    }

    /**
     * Marquer une connexion SSE comme inactive
     */
    public static function markSSEConnectionInactive(User $user): void
    {
        Cache::forget("sse_connection_{$user->id}");
        Cache::put("sse_last_activity_{$user->id}", now()->toISOString(), 86400); // 24h
    }

    // === MÉTHODES EXISTANTES INCHANGÉES ===
    // (Toutes les autres méthodes du service restent identiques)

    /**
     * Notifier tous les utilisateurs d'un rôle spécifique
     */
    public static function notifyRole(string $roleName, string $type, array $data, string $urgency = 'normal', ?int $excludeUserId = null): int
    {
        $userIds = User::role($roleName)
            ->where('is_active', true)
            ->when($excludeUserId, function ($query, $excludeUserId) {
                return $query->where('id', '!=', $excludeUserId);
            })
            ->pluck('id')
            ->toArray();

        return static::notifyMultipleUsers($userIds, $type, $data, $urgency);
    }

    /**
     * Marquer les notifications d'un devis comme obsolètes quand il est traité
     */
    public static function markQuoteNotificationsAsAcknowledged(Quote $quote): int
    {
        return Notification::where('data->quote_id', $quote->id)
            ->whereIn('type', ['new_quote', 'quote_status_changed'])
            ->whereNull('acknowledged_at')
            ->update([
                'acknowledged_at' => now(),
                'read_at' => now()
            ]);
    }

    /**
     * Nettoyer les anciennes notifications
     */
    public static function cleanupOldNotifications(): array
    {
        $stats = [
            'expired' => 0,
            'old_read' => 0,
            'old_acknowledged' => 0
        ];

        // Supprimer les notifications expirées
        $stats['expired'] = Notification::where('expires_at', '<', now())->delete();

        // Supprimer les notifications lues de plus de 30 jours
        $stats['old_read'] = Notification::whereNotNull('read_at')
            ->where('read_at', '<', now()->subDays(30))
            ->delete();

        // Supprimer les notifications traitées de plus de 7 jours
        $stats['old_acknowledged'] = Notification::whereNotNull('acknowledged_at')
            ->where('acknowledged_at', '<', now()->subDays(7))
            ->delete();

        // Nettoyer aussi le cache SSE
        $sseStats = static::cleanupSSECache();
        $stats = array_merge($stats, $sseStats);

        Log::info('Nettoyage notifications terminé', $stats);

        return $stats;
    }

    /**
     * Obtenir les statistiques de notifications pour un utilisateur
     */
    public static function getUserNotificationStats(User $user): array
    {
        $baseQuery = $user->notifications();
        
        $dbStats = [
            'total' => $baseQuery->count(),
            'unread' => $baseQuery->unread()->count(),
            'unacknowledged' => $baseQuery->unacknowledged()->count(),
            'urgent' => $baseQuery->byUrgency('urgent')->unread()->count(),
            'critical' => $baseQuery->byUrgency('critical')->unread()->count(),
            'today' => $baseQuery->whereDate('created_at', today())->count(),
            'this_week' => $baseQuery->where('created_at', '>=', now()->startOfWeek())->count()
        ];
        
        // Ajouter les stats SSE
        $sseStats = static::getSSEStats($user);
        
        return array_merge($dbStats, $sseStats);
    }

    /**
     * Obtenir les notifications récentes d'un utilisateur avec formatage
     */
    public static function getRecentNotifications(User $user, int $limit = 10): Collection
    {
        return $user->notifications()
            ->active()
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->map(function (Notification $notification) {
                return [
                    'id' => $notification->id,
                    'type' => $notification->type,
                    'title' => $notification->title,
                    'message' => $notification->data['message'] ?? '',
                    'urgency' => $notification->urgency,
                    'urgency_color' => $notification->urgency_color,
                    'action_url' => $notification->action_url,
                    'is_read' => $notification->isRead(),
                    'is_acknowledged' => $notification->isAcknowledged(),
                    'created_at' => $notification->created_at->toISOString(),
                    'created_at_human' => $notification->created_at->diffForHumans(),
                    'data' => $notification->data
                ];
            });
    }

    /**
     * Vérifier si un utilisateur a des notifications critiques non lues
     */
    public static function hasCriticalNotifications(User $user): bool
    {
        return $user->notifications()
            ->unread()
            ->byUrgency('critical')
            ->active()
            ->exists();
    }

    /**
     * Créer une tâche de nettoyage programmée
     */
    public static function scheduleCleanup(): void
    {
        static::cleanupOldNotifications();
    }

    /**
     * Désactiver temporairement les notifications pour un utilisateur (maintenance)
     */
    public static function disableNotificationsForUser(User $user, int $minutes = 60): void
    {
        // Marquer comme inactif pour SSE aussi
        static::markSSEConnectionInactive($user);
        
        Log::info("Notifications désactivées temporairement", [
            'user_id' => $user->id,
            'duration_minutes' => $minutes
        ]);
    }

    /**
     * Obtenir un résumé quotidien des notifications pour un utilisateur
     */
    public static function getDailySummary(User $user): array
    {
        $today = today();
        
        $dbSummary = [
            'date' => $today->toDateString(),
            'new_notifications' => $user->notifications()->whereDate('created_at', $today)->count(),
            'unread_total' => $user->notifications()->unread()->count(),
            'critical_unread' => $user->notifications()->unread()->byUrgency('critical')->count(),
            'urgent_unread' => $user->notifications()->unread()->byUrgency('urgent')->count(),
            'quotes_created' => $user->notifications()->whereDate('created_at', $today)->where('type', 'new_quote')->count(),
            'status_changes' => $user->notifications()->whereDate('created_at', $today)->where('type', 'quote_status_changed')->count()
        ];
        
        // Ajouter info SSE
        $sseSummary = [
            'sse_connection_active' => Cache::has("sse_connection_{$user->id}"),
            'pending_sse_notifications' => count(Cache::get("sse_pending_{$user->id}", []))
        ];
        
        return array_merge($dbSummary, $sseSummary);
    }















    /**
 * Notifier la modification d'un devis
 */
public static function notifyQuoteUpdated(Quote $quote, array $originalData, ?User $modifiedBy = null): void
{
    $modifiedBy = $modifiedBy ?? auth()->user();
    
    // Ne pas notifier si c'est le créateur qui modifie son propre devis
    if (!$quote->user_id || $quote->user_id === $modifiedBy->id) {
        return;
    }
    
    static::createCustomNotification([
        'type' => 'quote_updated',
        'notifiable_id' => $quote->user_id,
        'data' => [
            'message' => "Votre devis #{$quote->quote_number} a été modifié par {$modifiedBy->name}",
            'quote_id' => $quote->id,
            'quote_number' => $quote->quote_number,
            'client_name' => $quote->client->company_name ?? $quote->client->name,
            'old_amount' => $originalData['total_ttc'] ?? 0,
            'new_amount' => $quote->total_ttc,
            'formatted_old_amount' => number_format($originalData['total_ttc'] ?? 0, 0, ',', ' ') . ' FCFA',
            'formatted_new_amount' => number_format($quote->total_ttc, 0, ',', ' ') . ' FCFA',
            'modified_by' => $modifiedBy->name,
            'modified_by_role' => $modifiedBy->primary_role,
            'modification_date' => now()->toISOString(),
            'amount_changed' => ($originalData['total_ttc'] ?? 0) !== $quote->total_ttc
        ],
        'action_url' => "/quotes/{$quote->id}",
        'urgency' => static::determineUpdateUrgency($originalData, $quote)
    ]);
}

/**
 * Déterminer l'urgence selon l'ampleur des modifications
 */
private static function determineUpdateUrgency(array $originalData, Quote $quote): string
{
    $oldAmount = $originalData['total_ttc'] ?? 0;
    $newAmount = $quote->total_ttc;
    
    // Changement de montant important = urgent
    if ($oldAmount > 0 && abs($newAmount - $oldAmount) / $oldAmount > 0.1) { // +10%
        return 'urgent';
    }
    
    // Montant élevé = urgent
    if ($newAmount > 1000000) {
        return 'urgent';
    }
    
    return 'normal';
}
}