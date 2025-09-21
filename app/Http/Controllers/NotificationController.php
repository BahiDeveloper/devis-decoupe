<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NotificationController extends Controller
{
    /**
     * Stream SSE pour les notifications temps réel
     */
    public function stream(Request $request): StreamedResponse
    {
        $userId = auth()->id();
        
        return response()->stream(function () use ($userId) {
            // Headers SSE
            echo "retry: 3000\n";
            echo "data: " . json_encode(['type' => 'connected', 'message' => 'Connexion établie']) . "\n\n";
            ob_flush();
            flush();

            $lastId = 0;
            
            while (true) {
                // Vérifier les nouvelles notifications
                $notifications = Notification::where('notifiable_id', $userId)
                    ->where('id', '>', $lastId)
                    ->unread()
                    ->active()
                    ->orderBy('created_at', 'desc')
                    ->get();

                foreach ($notifications as $notification) {
                    $data = [
                        'id' => $notification->id,
                        'type' => $notification->type,
                        'title' => $notification->title,
                        'message' => $notification->data['message'] ?? '',
                        'urgency' => $notification->urgency,
                        'urgency_color' => $notification->urgency_color,
                        'action_url' => $notification->action_url,
                        'data' => $notification->data,
                        'created_at' => $notification->created_at->toISOString(),
                        'created_at_human' => $notification->created_at->diffForHumans()
                    ];

                    echo "id: {$notification->id}\n";
                    echo "event: notification\n";
                    echo "data: " . json_encode($data) . "\n\n";
                    
                    $lastId = $notification->id;
                }

                ob_flush();
                flush();

                // Pause de 2 secondes avant la prochaine vérification
                sleep(2);

                // Vérifier si la connexion est encore active
                if (connection_aborted()) {
                    break;
                }
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no' // Pour nginx
        ]);
    }

    
    /**
     * Obtenir les notifications de l'utilisateur pour les afficher dans la navbar
     */
    public function index(Request $request): JsonResponse
    {
        $user = auth()->user();
        $perPage = min($request->get('per_page', 20), 50);

        $notifications = $user->notifications()
            ->active()
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    
        return response()->json([
            'notifications' => $notifications->items(),
            'unread_count' => $user->notifications()->unread()->count(),
            'pagination' => [
                'current_page' => $notifications->currentPage(),
                'total' => $notifications->total(),
                'per_page' => $notifications->perPage()
            ]
        ]);
    }
    // public function index(Request $request)
    // {
    //     // Cette méthode reste pour le dropdown navbar - retourne JSON
    //     $query = Notification::where('notifiable_id', Auth::id())
    //         ->where('notifiable_type', 'App\\Models\\User')
    //         ->latest();

    //     // Filtres simples pour navbar
    //     if ($request->has('type')) {
    //         if ($request->type === 'conges') {
    //             $query->where('type', 'like', 'demande_conge%');
    //         } elseif ($request->type === 'courriers') {
    //             $query->where(function($q) {
    //                 $q->where('type', 'like', 'courrier%')
    //                 ->orWhere('type', 'like', 'paiement%');
    //             });
    //         }
    //     }

    //     if ($request->has('status')) {
    //         if ($request->status === 'unread') {
    //             $query->whereNull('read_at');
    //         } elseif ($request->status === 'read') {
    //             $query->whereNotNull('read_at');
    //         }
    //     }

    //     $notifications = $query->paginate(15);

    //     // TOUJOURS retourner JSON pour la navbar
    //     return response()->json([
    //         'notifications' => $notifications,
    //         'totalCount' => Notification::where('notifiable_id', Auth::id())
    //             ->where('notifiable_type', 'App\\Models\\User')->count(),
    //         'unreadCount' => Notification::where('notifiable_id', Auth::id())
    //             ->where('notifiable_type', 'App\\Models\\User')
    //             ->whereNull('read_at')->count()
    //     ]);
    // }

    public function getRecent(Request $request)
    {
        $notifications = auth()->user()->notifications()
            ->latest()
            ->take(10)
            ->get()
            ->map(function ($notification) {
                return [
                    'id' => $notification->id,
                    'type' => $notification->type,
                    'title' => $notification->title ?? 'Notification',
                    'message' => $notification->data['message'] ?? '',
                    'urgency' => $notification->urgency ?? 'normal',
                    'is_read' => $notification->isRead(),
                    'action_url' => $notification->action_url,
                    'created_at_human' => $notification->created_at->diffForHumans(),
                    'data' => $notification->data
                ];
            });

        return response()->json([
            'success' => true,
            'notifications' => $notifications
        ]);
    }

    /**
     * Marquer une notification comme lue
     */
    // public function markAsRead(Notification $notification): JsonResponse
    // {
    //     // Vérifier que la notification appartient à l'utilisateur
    //     if ($notification->notifiable_id !== auth()->id()) {
    //         return response()->json(['message' => 'Non autorisé'], 403);
    //     }

    //     $notification->markAsRead();

    //     return response()->json([
    //         'success' => true,
    //         'message' => 'Notification marquée comme lue'
    //     ]);
    // }

    /**
     * Marquer une notification comme traitée
     */
    public function acknowledge(Notification $notification): JsonResponse
    {
        if ($notification->notifiable_id !== auth()->id()) {
            return response()->json(['message' => 'Non autorisé'], 403);
        }

        $notification->markAsAcknowledged();

        return response()->json([
            'success' => true,
            'message' => 'Notification traitée'
        ]);
    }

    /**
     * Marquer toutes les notifications comme lues
     */
    // public function markAllAsRead(): JsonResponse
    // {
    //     $count = auth()->user()->notifications()
    //         ->unread()
    //         ->update(['read_at' => now()]);

    //     return response()->json([
    //         'success' => true,
    //         'message' => "{$count} notification(s) marquée(s) comme lues"
    //     ]);
    // }

    /**
     * Obtenir le nombre de notifications non lues
     */
    public function unreadCount(): JsonResponse
    {
        $count = auth()->user()->notifications()
            ->unread()
            ->active()
            ->count();

        return response()->json(['unread_count' => $count]);
    }


    /**
     * Supprimer une notification
    */
    public function destroy(Notification $notification)
    {
        // $this->authorize('delete', $notification);
        $notification->delete();
        
        return back()->with('success', 'Notification supprimée');
    }



    // public function bulkAction(Request $request)
    // {
    //     $action = $request->action;
    //     $ids = $request->selected_ids;

    //     switch ($action) {
    //         case 'mark_read':
    //             Notification::whereIn('id', $ids)->update(['lue' => true]);
    //             break;
    //         case 'mark_unread':
    //             Notification::whereIn('id', $ids)->update(['lue' => false]);
    //             break;
    //         case 'delete':
    //             Notification::whereIn('id', $ids)->delete();
    //             break;
    //     }

    //     return back()->with('success', 'Action effectuée');
    // }











/******************* V2 **************** */
// Dans NotificationController

// public function index(Request $request)
// {
//     $query = Notification::where('notifiable_id', Auth::id())
//         ->where('notifiable_type', 'App\\Models\\User')
//         ->latest();

//     // Filtres...
//     if ($request->has('status')) {
//         if ($request->status === 'unread') {
//             $query->whereNull('read_at');  // ✅ Au lieu de where('lue', false)
//         } elseif ($request->status === 'read') {
//             $query->whereNotNull('read_at');  // ✅ Au lieu de where('lue', true)
//         }
//     }

//     $notifications = $query->paginate(15);

//     return view('notifications.index', [
//         'notifications' => $notifications,
//         'totalCount' => Notification::where('notifiable_id', Auth::id())
//             ->where('notifiable_type', 'App\\Models\\User')->count(),
//         'unreadCount' => Notification::where('notifiable_id', Auth::id())
//             ->where('notifiable_type', 'App\\Models\\User')
//             ->whereNull('read_at')->count()  // ✅ Au lieu de where('lue', false)
//     ]);
// }

public function markAsRead($id)
{
    $notification = Notification::where('id', $id)
        ->where('notifiable_id', Auth::id())
        ->where('notifiable_type', 'App\\Models\\User')
        ->firstOrFail();
        
    $notification->update(['read_at' => now()]);  // ✅ Au lieu de ['lue' => true]
    
    return redirect()->back()->with('success', 'Notification marquée comme lue.');
}

public function markAllAsRead()
{
    Notification::where('notifiable_id', Auth::id())
        ->where('notifiable_type', 'App\\Models\\User')
        ->whereNull('read_at')  // ✅ Au lieu de where('lue', false)
        ->update(['read_at' => now()]);  // ✅ Au lieu de ['lue' => true]

    return back()->with('success', 'Toutes les notifications marquées comme lues');
}

public function bulkAction(Request $request)
{
    $action = $request->action;
    $ids = $request->selected_ids;

    $query = Notification::whereIn('id', $ids)
        ->where('notifiable_id', Auth::id())
        ->where('notifiable_type', 'App\\Models\\User');

    switch ($action) {
        case 'mark_read':
            $query->update(['read_at' => now()]);  // ✅ Au lieu de ['lue' => true]
            break;
        case 'mark_unread':
            $query->update(['read_at' => null]);   // ✅ Au lieu de ['lue' => false]
            break;
        case 'delete':
            $query->delete();
            break;
    }

    return back()->with('success', 'Action effectuée');
}
















/**
 * Afficher la page de listing complète des notifications
 * 
 * Cette méthode gère l'affichage de toutes les notifications avec filtres avancés,
 * pagination et actions groupées.
 */
public function listing(Request $request)
{
    // dd(Notification::where('notifiable_id', Auth::id())->get());
    $query = Notification::where('notifiable_id', Auth::id())
        // ->where('notifiable_type', 'App\\Models\\User')
        ->latest();
    
    // === FILTRES AVANCÉS ===
    
    // Filtre par type de notification
    if ($request->filled('type')) {
        $type = $request->get('type');
        
        switch ($type) {
            case 'conges':
                $query->where('type', 'like', 'demande_conge%');
                break;
                
            case 'courriers':
                $query->where(function($q) {
                    $q->where('type', 'like', 'courrier%')
                      ->orWhere('type', 'like', 'paiement%');
                });
                break;
                
            case 'new_quote':
                $query->where('type', 'new_quote');
                break;
                
            case 'quote_updated':
                $query->where('type', 'quote_updated');
                break;
                
            case 'quote_status_changed':
                $query->where('type', 'quote_status_changed');
                break;
                
            default:
                // Type spécifique exact
                $query->where('type', $type);
        }
    }

    // Filtre par statut de lecture
    if ($request->filled('status')) {
        $status = $request->get('status');
        
        if ($status === 'unread') {
            $query->whereNull('read_at');
        } elseif ($status === 'read') {
            $query->whereNotNull('read_at');
        }
    }

    

    // Filtre par urgence (si vous avez ce champ)
    if ($request->filled('urgency')) {
        $urgency = $request->get('urgency');
        $query->where('urgency', $urgency);
    }

    // Filtre par période
    if ($request->filled('period')) {
        $period = $request->get('period');
        
        switch ($period) {
            case 'today':
                $query->whereDate('created_at', today());
                break;
                
            case 'week':
                $query->where('created_at', '>=', now()->startOfWeek());
                break;
                
            case 'month':
                $query->where('created_at', '>=', now()->startOfMonth());
                break;
                
            case 'custom':
                if ($request->filled(['date_from', 'date_to'])) {
                    $query->whereBetween('created_at', [
                        $request->get('date_from'),
                        $request->get('date_to') . ' 23:59:59'
                    ]);
                }
                break;
        }
    }

    // Recherche textuelle dans le message
    if ($request->filled('search')) {
        $search = $request->get('search');
        $query->where(function($q) use ($search) {
            $q->where('title', 'like', "%{$search}%")
              ->orWhere('data->message', 'like', "%{$search}%")
              ->orWhere('data->quote_number', 'like', "%{$search}%")
              ->orWhere('data->client_name', 'like', "%{$search}%");
        });
    }

    // === PAGINATION ===
    $perPage = $request->get('per_page', 15);
    $perPage = in_array($perPage, [10, 15, 25, 50]) ? $perPage : 15;
    
    $notifications = $query->paginate($perPage)->withQueryString();

    // === STATISTIQUES ===
    $userId = Auth::id();
    
    $totalCount = Notification::where('notifiable_id', $userId)
        ->where('notifiable_type', 'App\\Models\\User')
        ->count();
    $unreadCount = Notification::where('notifiable_id', $userId)
        ->where('notifiable_type', 'App\\Models\\User')
        ->whereNull('read_at')
        ->count();
    
    // Statistiques par type
    $typeStats = Notification::where('notifiable_id', $userId)
        ->where('notifiable_type', 'App\\Models\\User')
        ->selectRaw('
            type,
            COUNT(*) as total,
            SUM(CASE WHEN read_at IS NULL THEN 1 ELSE 0 END) as unread
        ')
        ->groupBy('type')
        ->get()
        ->mapWithKeys(function ($item) {
            return [$item->type => [
                'total' => $item->total,
                'unread' => $item->unread
            ]];
        });

    // Statistiques par urgence
    $urgencyStats = Notification::where('notifiable_id', $userId)
        ->where('notifiable_type', 'App\\Models\\User')
        ->selectRaw('
            urgency,
            COUNT(*) as total,
            SUM(CASE WHEN read_at IS NULL THEN 1 ELSE 0 END) as unread
        ')
        ->whereNotNull('urgency')
        ->groupBy('urgency')
        ->get()
        ->mapWithKeys(function ($item) {
            return [$item->urgency => [
                'total' => $item->total,
                'unread' => $item->unread
            ]];
        });

    // === DONNÉES POUR LA VUE ===
    $data = [
        'notifications' => $notifications,
        'totalCount' => $totalCount,
        'unreadCount' => $unreadCount,
        'typeStats' => $typeStats,
        'urgencyStats' => $urgencyStats,
        'currentFilters' => [
            'type' => $request->get('type'),
            'status' => $request->get('status'),
            'urgency' => $request->get('urgency'),
            'period' => $request->get('period'),
            'search' => $request->get('search'),
            'date_from' => $request->get('date_from'),
            'date_to' => $request->get('date_to'),
            'per_page' => $perPage
        ]
    ];

    // === GESTION REQUÊTES AJAX ===
    if ($request->ajax()) {
        // Retourner seulement la liste pour les requêtes AJAX (refresh partiel)
        return view('notifications.partials.notification-list', $data);
    }

    // === LOGS POUR DEBUG ===
    Log::info('Page listing notifications accédée', [
        'user_id' => $userId,
        'total_notifications' => $totalCount,
        'unread_notifications' => $unreadCount,
        'filters_applied' => array_filter($data['currentFilters']),
        'results_count' => $notifications->count()
    ]);

    // TOUJOURS retourner la vue HTML pour la page complète
    return view('notifications.listing', $data);
}

/**
 * Obtenir le titre d'une notification selon son type
 * 
 * @param object $notification
 * @return string
 */
private function getNotificationTitle($notification): string
{
    // Si un titre existe déjà, l'utiliser
    if (!empty($notification->title)) {
        return $notification->title;
    }

    // Générer un titre selon le type
    return match($notification->type) {
        'new_quote' => '💼 Nouveau devis créé',
        'quote_updated' => '✏️ Devis modifié', 
        'quote_status_changed' => '🔄 Statut de devis changé',
        'demande_conge_soumise' => '📅 Demande de congé soumise',
        'demande_conge_approuvee' => '✅ Demande de congé approuvée',
        'demande_conge_rejetee' => '❌ Demande de congé rejetée',
        'courrier_recu' => '📨 Nouveau courrier reçu',
        'courrier_traite' => '✅ Courrier traité',
        'paiement_effectue' => '💰 Paiement effectué',
        'paiement_retard' => '⚠️ Paiement en retard',
        'quote_expired_soon' => '⏰ Devis expire bientôt',
        'quote_expired' => '⏰ Devis expiré',
        'system_maintenance' => '🔧 Maintenance système',
        'user_message' => '💬 Message utilisateur',
        default => '🔔 Notification'
    };
}

/**
 * Formater les données d'une notification pour l'affichage
 * 
 * @param object $notification
 * @return array
 */
private function formatNotificationData($notification): array
{
    $data = $notification->data ?? [];
    
    return [
        'id' => $notification->id,
        'type' => $notification->type,
        'title' => $this->getNotificationTitle($notification),
        'message' => $data['message'] ?? 'Aucun message',
        'urgency' => $notification->urgency ?? 'normal',
        'is_read' => !is_null($notification->read_at),
        'action_url' => $notification->action_url ?? $data['action_url'] ?? null,
        'created_at' => $notification->created_at,
        'created_at_human' => $notification->created_at->diffForHumans(),
        
        // Données spécifiques aux devis
        'quote_data' => [
            'quote_id' => $data['quote_id'] ?? null,
            'quote_number' => $data['quote_number'] ?? null,
            'client_name' => $data['client_name'] ?? null,
            'old_amount' => $data['old_amount'] ?? null,
            'new_amount' => $data['new_amount'] ?? null,
            'formatted_old_amount' => $data['formatted_old_amount'] ?? null,
            'formatted_new_amount' => $data['formatted_new_amount'] ?? null,
            'old_status' => $data['old_status'] ?? null,
            'new_status' => $data['new_status'] ?? null,
            'modified_by' => $data['modified_by'] ?? $data['created_by'] ?? null,
            'modified_by_role' => $data['modified_by_role'] ?? null,
        ],
        
        // Données brutes pour usage avancé
        'raw_data' => $data
    ];
}

/**
 * Exporter les notifications en CSV
 */
public function export(Request $request)
{
    // Appliquer les mêmes filtres que listing()
    $query = Notification::where('notifiable_id', Auth::id())
        ->where('notifiable_type', 'App\\Models\\User')
        ->latest();
    
    // ... Appliquer les filtres de la méthode listing() ...
    
    $notifications = $query->get();
    
    $filename = 'notifications_' . Auth::id() . '_' . now()->format('Y-m-d_H-i-s') . '.csv';
    
    $headers = [
        'Content-Type' => 'text/csv',
        'Content-Disposition' => "attachment; filename=\"{$filename}\"",
    ];
    
    return response()->stream(function() use ($notifications) {
        $handle = fopen('php://output', 'w');
        
        // En-têtes CSV
        fputcsv($handle, [
            'ID', 'Type', 'Titre', 'Message', 'Urgence', 'Lu', 
            'Date création', 'URL Action', 'Données'
        ]);
        
        // Données
        foreach ($notifications as $notification) {
            $formatted = $this->formatNotificationData($notification);
            
            fputcsv($handle, [
                $formatted['id'],
                $formatted['type'],
                $formatted['title'],
                $formatted['message'],
                $formatted['urgency'],
                $formatted['is_read'] ? 'Oui' : 'Non',
                $formatted['created_at']->format('Y-m-d H:i:s'),
                $formatted['action_url'] ?? '',
                json_encode($formatted['raw_data'], JSON_UNESCAPED_UNICODE)
            ]);
        }
        
        fclose($handle);
    }, 200, $headers);
}
}