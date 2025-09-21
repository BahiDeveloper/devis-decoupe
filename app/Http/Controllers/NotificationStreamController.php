<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controller pour gérer les Server-Sent Events (SSE)
 * 
 * Les SSE permettent d'envoyer des notifications en temps réel du serveur vers le navigateur
 * via une connexion HTTP persistante. Plus simple que WebSockets pour les notifications.
 */
class NotificationStreamController extends Controller
{
    /**
     * Stream principal des notifications SSE
     * 
     * Cette méthode crée une connexion persistante avec le navigateur pour envoyer
     * les notifications en temps réel à l'utilisateur connecté.
     * 
     * @param Request $request
     * @return StreamedResponse
     */
    public function stream(Request $request): StreamedResponse
    {
        // Vérifier que l'utilisateur est authentifié
        $user = auth()->user();
        if (!$user) {
            abort(401, 'Non authentifié');
        }

        Log::info('Nouvelle connexion SSE', [
            'user_id' => $user->id,
            'user_name' => $user->name,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent()
        ]);

        // Créer une réponse streamée (connexion persistante)
        return new StreamedResponse(function() use ($user) {
            
            // === CONFIGURATION SSE ===
            // Headers requis pour SSE
            header('Content-Type: text/plain; charset=utf-8');
            header('Cache-Control: no-cache');
            header('Connection: keep-alive');
            header('X-Accel-Buffering: no'); // Nginx: désactiver le buffering
            
            // Éviter les timeouts PHP
            set_time_limit(0);
            ignore_user_abort(false);
            
            // === VARIABLES DE GESTION ===
            $lastEventId = 0;
            $connectionId = uniqid('sse_', true);
            $heartbeatInterval = 30; // Ping toutes les 30 secondes
            $lastHeartbeat = time();
            $maxIdleTime = 300; // 5 minutes max sans activité
            $startTime = time();
            
            Log::info('Connexion SSE établie', [
                'user_id' => $user->id,
                'connection_id' => $connectionId,
                'heartbeat_interval' => $heartbeatInterval
            ]);

            // === ENVOI MESSAGE DE CONNEXION ===
            $this->sendSSEMessage([
                'type' => 'connection_established',
                'data' => [
                    'connection_id' => $connectionId,
                    'user_id' => $user->id,
                    'timestamp' => now()->toISOString(),
                    'message' => 'Connexion notifications établie'
                ]
            ]);

            // === BOUCLE PRINCIPALE ===
            while (true) {
                // Vérifier si la connexion est encore active
                if (connection_aborted()) {
                    Log::info('Connexion SSE fermée par le client', [
                        'user_id' => $user->id,
                        'connection_id' => $connectionId,
                        'duration' => time() - $startTime
                    ]);
                    break;
                }

                // Vérifier timeout de connexion
                if (time() - $startTime > $maxIdleTime) {
                    Log::info('Timeout connexion SSE', [
                        'user_id' => $user->id,
                        'connection_id' => $connectionId,
                        'max_idle_time' => $maxIdleTime
                    ]);
                    
                    $this->sendSSEMessage([
                        'type' => 'connection_timeout',
                        'data' => ['message' => 'Connexion fermée pour inactivité']
                    ]);
                    break;
                }

                // === MARQUER LA CONNEXION COMME ACTIVE ===
                \App\Services\NotificationService::markSSEConnectionActive($user, $connectionId);

                // === RÉCUPÉRATION DES NOUVELLES NOTIFICATIONS ===
                $newNotifications = $this->getNewNotifications($user, $lastEventId);
                
                // Envoyer chaque nouvelle notification
                foreach ($newNotifications as $notification) {
                    $this->sendNotification($notification);
                    $lastEventId = $notification->id;
                }

                // === HEARTBEAT (PING) ===
                // Envoyer un ping périodique pour maintenir la connexion active
                if (time() - $lastHeartbeat >= $heartbeatInterval) {
                    $this->sendHeartbeat($user, $connectionId);
                    $lastHeartbeat = time();
                }

                // === VÉRIFICATION COMMANDES SPÉCIALES ===
                // Vérifier s'il y a des commandes dans le cache (ex: forcer déconnexion)
                $command = Cache::get("sse_command_{$user->id}_{$connectionId}");
                if ($command) {
                    Cache::forget("sse_command_{$user->id}_{$connectionId}");
                    
                    if ($command === 'disconnect') {
                        Log::info('Déconnexion SSE forcée', [
                            'user_id' => $user->id,
                            'connection_id' => $connectionId
                        ]);
                        
                        $this->sendSSEMessage([
                            'type' => 'forced_disconnect',
                            'data' => ['message' => 'Déconnexion demandée par le serveur']
                        ]);
                        break;
                    }
                }

                // Petite pause pour éviter de surcharger le CPU
                usleep(500000); // 0.5 seconde
                
                // Flush des données vers le navigateur
                if (ob_get_level()) {
                    ob_flush();
                }
                flush();
            }

            // === NETTOYAGE EN FIN DE CONNEXION ===
            \App\Services\NotificationService::markSSEConnectionInactive($user);
            
            Log::info('Connexion SSE terminée', [
                'user_id' => $user->id,
                'connection_id' => $connectionId,
                'total_duration' => time() - $startTime,
                'last_event_id' => $lastEventId
            ]);

        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no'
        ]);
    }

    /**
     * Récupérer les nouvelles notifications pour un utilisateur
     * 
     * @param User $user
     * @param int $lastEventId Dernier ID de notification traité
     * @return \Illuminate\Database\Eloquent\Collection
     */
    private function getNewNotifications(User $user, int $lastEventId)
    {
        return $user->notifications()
            ->where('id', '>', $lastEventId)
            ->whereNull('read_at') // Seulement les non lues
            ->active() // Seulement les non expirées
            ->orderBy('id', 'asc')
            ->take(10) // Limiter pour éviter l'overload
            ->get();
    }

    /**
     * Envoyer une notification via SSE
     * 
     * @param \App\Models\Notification $notification
     */
    private function sendNotification($notification): void
    {
        $data = [
            'type' => 'new_notification',
            'data' => [
                'id' => $notification->id,
                'type' => $notification->type,
                'title' => $notification->title,
                'message' => $notification->data['message'] ?? '',
                'urgency' => $notification->urgency,
                'urgency_color' => $notification->urgency_color,
                'action_url' => $notification->action_url,
                'created_at' => $notification->created_at->toISOString(),
                'created_at_human' => $notification->created_at->diffForHumans(),
                'quote_data' => $this->extractQuoteData($notification),
                'full_data' => $notification->data
            ]
        ];

        $this->sendSSEMessage($data, $notification->id);

        Log::info('Notification SSE envoyée', [
            'notification_id' => $notification->id,
            'type' => $notification->type,
            'user_id' => $notification->notifiable_id,
            'urgency' => $notification->urgency
        ]);
    }

    /**
     * Extraire les données du devis d'une notification
     * 
     * @param \App\Models\Notification $notification
     * @return array|null
     */
    private function extractQuoteData($notification): ?array
    {
        $data = $notification->data;
        
        if (!isset($data['quote_id'])) {
            return null;
        }

        return [
            'quote_id' => $data['quote_id'] ?? null,
            'quote_number' => $data['quote_number'] ?? null,
            'client_name' => $data['client_name'] ?? null,
            'amount' => $data['formatted_amount'] ?? null,
            'status' => $data['new_status'] ?? null,
            'created_by' => $data['created_by'] ?? null
        ];
    }

    /**
     * Envoyer un message de heartbeat (maintien de connexion)
     * 
     * @param User $user
     * @param string $connectionId
     */
    private function sendHeartbeat(User $user, string $connectionId): void
    {
        $stats = \App\Services\NotificationService::getUserNotificationStats($user);
        
        $data = [
            'type' => 'heartbeat',
            'data' => [
                'timestamp' => now()->toISOString(),
                'connection_id' => $connectionId,
                'stats' => $stats,
                'server_time' => now()->format('H:i:s')
            ]
        ];

        $this->sendSSEMessage($data);
    }

    /**
     * Envoyer un message SSE formaté
     * 
     * @param array $data
     * @param int|null $eventId
     */
    private function sendSSEMessage(array $data, ?int $eventId = null): void
    {
        // Format SSE standard
        if ($eventId) {
            echo "id: {$eventId}\n";
        }
        
        echo "event: notification\n";
        echo "data: " . json_encode($data, JSON_UNESCAPED_UNICODE) . "\n\n";
        
        // Force l'envoi immédiat
        if (ob_get_level()) {
            ob_flush();
        }
        flush();
    }

    /**
     * Endpoint pour tester la connexion SSE
     * 
     * @return Response
     */
    public function ping(): Response
    {
        $user = auth()->user();
        
        return response()->json([
            'status' => 'ok',
            'user_id' => $user?->id,
            'timestamp' => now()->toISOString(),
            'message' => 'SSE endpoint accessible'
        ]);
    }

    /**
     * Forcer la déconnexion SSE d'un utilisateur (admin)
     * 
     * @param Request $request
     * @param int $userId
     * @return Response
     */
    public function forceDisconnect(Request $request, int $userId): Response
    {
        // Vérifier les permissions admin
        if (!auth()->user()?->hasRole('admin')) {
            abort(403);
        }

        // Mettre une commande dans le cache pour forcer la déconnexion
        $connectionPattern = "sse_command_{$userId}_*";
        
        // Pour simplifier, on utilise un pattern générique
        Cache::put("sse_force_disconnect_{$userId}", true, 60);
        
        Log::info('Déconnexion SSE forcée', [
            'target_user_id' => $userId,
            'admin_user_id' => auth()->id()
        ]);

        return response()->json([
            'success' => true,
            'message' => "Déconnexion SSE forcée pour l'utilisateur {$userId}"
        ]);
    }

    /**
     * Obtenir les statistiques des connexions SSE actives
     * 
     * @return Response
     */
    public function getConnectionStats(): Response
    {
        // Vérifier les permissions admin
        if (!auth()->user()?->hasRole('admin')) {
            abort(403);
        }

        // Pour une vraie implémentation, on stockerait les connexions actives en Redis
        // Ici on simule avec des données basiques
        
        $stats = [
            'active_connections' => 0, // À implémenter avec Redis
            'total_connections_today' => 0,
            'average_connection_duration' => 0,
            'notifications_sent_today' => \App\Models\Notification::whereDate('created_at', today())->count(),
            'most_active_users' => []
        ];

        return response()->json($stats);
    }
}