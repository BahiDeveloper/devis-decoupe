<?php

namespace App\Http\Controllers;

use App\Models\Quote;
use App\Models\QuoteHistory;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;

class QuoteHistoryController extends Controller
{
    /**
     * Display quote history for a specific quote.
     */
    public function index(Quote $quote, Request $request): View
    {
        $query = $quote->histories()->with('user');

        // Filtres
        if ($request->filled('action')) {
            $query->byAction($request->action);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('date_from') && $request->filled('date_to')) {
            $query->betweenDates(
                Carbon::parse($request->date_from),
                Carbon::parse($request->date_to)
            );
        }

        if ($request->filled('automated')) {
            if ($request->automated === 'true') {
                $query->automated();
            } elseif ($request->automated === 'false') {
                $query->manual();
            }
        }

        $histories = $query->orderBy('created_at', 'desc')->paginate(20)->withQueryString();

        // Statistiques de l'historique
        $stats = [
            'total_actions' => $quote->histories()->count(),
            'manual_actions' => $quote->histories()->manual()->count(),
            'automated_actions' => $quote->histories()->automated()->count(),
            'status_changes' => $quote->histories()->statusChanges()->count(),
            'price_changes' => $quote->histories()->priceChanges()->count(),
            'unique_users' => $quote->histories()->distinct('user_id')->count(),
            'last_activity' => $quote->histories()->latest()->first()?->created_at
        ];

        // Actions disponibles pour filtrage
        $availableActions = [
            'created' => 'Création',
            'updated' => 'Modification',
            'status_changed' => 'Changement de statut',
            'line_added' => 'Ligne ajoutée',
            'line_updated' => 'Ligne modifiée',
            'line_removed' => 'Ligne supprimée',
            'dxf_uploaded' => 'Fichier DXF uploadé',
            'laser_time_imported' => 'Temps laser importé',
            'sent_to_client' => 'Envoyé au client',
            'client_response' => 'Réponse client',
            'pdf_generated' => 'PDF généré'
        ];

        // Utilisateurs ayant interagi avec ce devis
        $users = $quote->histories()
            ->join('users', 'quote_histories.user_id', '=', 'users.id')
            ->select('users.id', 'users.name')
            ->distinct()
            ->orderBy('users.name')
            ->get();

        return view('quote-histories.index', compact(
            'quote', 'histories', 'stats', 'availableActions', 'users'
        ));
    }

    /**
     * Display a specific history entry.
     */
    public function show(QuoteHistory $quoteHistory): View
    {
        $quoteHistory->load(['quote.client', 'user']);
        
        // Détails des changements
        $changedFields = $quoteHistory->getChangedFieldsDetails();
        
        return view('quote-histories.show', compact('quoteHistory', 'changedFields'));
    }

    /**
     * Display global activity log.
     */
    public function activityLog(Request $request): View
    {
        $query = QuoteHistory::with(['quote.client', 'user']);

        // Filtres globaux
        if ($request->filled('action')) {
            $query->byAction($request->action);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('quote_id')) {
            $query->where('quote_id', $request->quote_id);
        }

        if ($request->filled('client_id')) {
            $query->whereHas('quote', function ($q) use ($request) {
                $q->where('client_id', $request->client_id);
            });
        }

        if ($request->filled('date_from') && $request->filled('date_to')) {
            $query->betweenDates(
                Carbon::parse($request->date_from),
                Carbon::parse($request->date_to)
            );
        }

        if ($request->filled('significant_only') && $request->significant_only === 'true') {
            $query->whereIn('action', [
                'created', 'status_changed', 'laser_time_imported', 
                'sent_to_client', 'client_response'
            ]);
        }

        $activities = $query->orderBy('created_at', 'desc')->paginate(30)->withQueryString();

        // Statistiques globales
        $globalStats = $this->getGlobalActivityStats($request);

        // Données pour les filtres
        $filterData = [
            'actions' => QuoteHistory::distinct('action')->pluck('action'),
            'users' => \App\Models\User::orderBy('name')->get(),
            'clients' => \App\Models\Client::active()->orderBy('company_name')->get()
        ];

        return view('quote-histories.activity-log', compact(
            'activities', 'globalStats', 'filterData'
        ));
    }

    /**
     * Get timeline data for a quote.
     */
    public function getTimeline(Quote $quote): JsonResponse
    {
        $histories = $quote->histories()
            ->with('user')
            ->orderBy('created_at', 'asc')
            ->get();

        $timeline = $histories->map(function ($history) {
            return [
                'id' => $history->id,
                'date' => $history->created_at->toISOString(),
                'formatted_date' => $history->created_at->format('d/m/Y H:i'),
                'action' => $history->action,
                'action_label' => $history->action_label,
                'description' => $history->description,
                'user' => $history->formatted_user,
                'is_significant' => $history->isSignificantChange(),
                'is_automated' => $history->is_automated,
                'has_price_change' => $history->hasPriceChange(),
                'price_change' => $history->formatted_price_change,
                'old_status' => $history->old_status,
                'new_status' => $history->new_status
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $timeline
        ]);
    }

    /**
     * Compare two versions of a quote.
     */
    public function compare(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'quote_id' => 'required|exists:quotes,id',
            'history_id_1' => 'required|exists:quote_histories,id',
            'history_id_2' => 'required|exists:quote_histories,id'
        ]);

        try {
            $history1 = QuoteHistory::findOrFail($validated['history_id_1']);
            $history2 = QuoteHistory::findOrFail($validated['history_id_2']);

            // Vérifier que les deux historiques appartiennent au même devis
            if ($history1->quote_id !== $history2->quote_id || 
                $history1->quote_id != $validated['quote_id']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Les historiques ne correspondent pas au même devis'
                ], 400);
            }

            $comparison = $this->buildComparison($history1, $history2);

            return response()->json([
                'success' => true,
                'data' => $comparison
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la comparaison: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export activity log.
     */
    public function exportActivityLog(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'format' => 'required|in:excel,csv,pdf',
            'filters' => 'nullable|array',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date'
        ]);

        try {
            // Ici on implémenterait l'export
            // return Excel::download(new ActivityLogExport($validated), "activity_log.{$validated['format']}");

            return response()->json([
                'success' => true,
                'message' => 'Export en cours de génération...'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'export: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get activity statistics for a specific period.
     */
    public function getActivityStats(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'period' => 'required|in:day,week,month,year',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date'
        ]);

        try {
            $stats = $this->calculatePeriodStats($validated);

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du calcul: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user activity summary.
     */
    public function getUserActivity(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date'
        ]);

        $startDate = $validated['date_from'] ? 
            Carbon::parse($validated['date_from']) : 
            now()->subDays(30);
        
        $endDate = $validated['date_to'] ? 
            Carbon::parse($validated['date_to']) : 
            now();

        $query = QuoteHistory::betweenDates($startDate, $endDate);

        if (isset($validated['user_id'])) {
            $query->where('user_id', $validated['user_id']);
        }

        $userStats = $query->selectRaw('
                user_id,
                COUNT(*) as total_actions,
                COUNT(DISTINCT quote_id) as quotes_touched,
                SUM(CASE WHEN action = "status_changed" THEN 1 ELSE 0 END) as status_changes,
                SUM(CASE WHEN action = "created" THEN 1 ELSE 0 END) as quotes_created
            ')
            ->with('user')
            ->groupBy('user_id')
            ->orderBy('total_actions', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $userStats->map(function ($stat) {
                return [
                    'user_name' => $stat->user?->name ?? 'Utilisateur supprimé',
                    'total_actions' => $stat->total_actions,
                    'quotes_touched' => $stat->quotes_touched,
                    'status_changes' => $stat->status_changes,
                    'quotes_created' => $stat->quotes_created,
                    'activity_rate' => $stat->quotes_touched > 0 ? 
                        round($stat->total_actions / $stat->quotes_touched, 1) : 0
                ];
            })
        ]);
    }

    /**
     * Clean up old history entries.
     */
    public function cleanup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'older_than_days' => 'required|integer|min:30|max:3650',
            'keep_significant' => 'boolean',
            'dry_run' => 'boolean'
        ]);

        try {
            $cutoffDate = now()->subDays($validated['older_than_days']);
            
            $query = QuoteHistory::where('created_at', '<', $cutoffDate);

            if ($validated['keep_significant'] ?? true) {
                $query->whereNotIn('action', [
                    'created', 'status_changed', 'laser_time_imported', 
                    'sent_to_client', 'client_response'
                ]);
            }

            if ($validated['dry_run'] ?? true) {
                $count = $query->count();
                
                return response()->json([
                    'success' => true,
                    'message' => "Simulation: {$count} entrées seraient supprimées",
                    'count' => $count
                ]);
            } else {
                $deleted = $query->delete();
                
                return response()->json([
                    'success' => true,
                    'message' => "{$deleted} entrées d'historique supprimées",
                    'deleted' => $deleted
                ]);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du nettoyage: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Helper methods.
     */
    private function getGlobalActivityStats(Request $request): array
    {
        $startDate = $request->filled('date_from') ? 
            Carbon::parse($request->date_from) : 
            now()->subDays(30);
        
        $endDate = $request->filled('date_to') ? 
            Carbon::parse($request->date_to) : 
            now();

        return QuoteHistory::getActivityStats($startDate, $endDate);
    }

    private function buildComparison(QuoteHistory $history1, QuoteHistory $history2): array
    {
        $fields1 = $history1->new_values ?? [];
        $fields2 = $history2->new_values ?? [];

        $allFields = array_unique(array_merge(array_keys($fields1), array_keys($fields2)));
        
        $differences = [];
        
        foreach ($allFields as $field) {
            $value1 = $fields1[$field] ?? null;
            $value2 = $fields2[$field] ?? null;
            
            if ($value1 !== $value2) {
                $differences[$field] = [
                    'field' => $field,
                    'value_1' => $value1,
                    'value_2' => $value2,
                    'changed' => true
                ];
            }
        }

        return [
            'history_1' => [
                'id' => $history1->id,
                'date' => $history1->formatted_date,
                'action' => $history1->action_label,
                'user' => $history1->formatted_user
            ],
            'history_2' => [
                'id' => $history2->id,
                'date' => $history2->formatted_date,
                'action' => $history2->action_label,
                'user' => $history2->formatted_user
            ],
            'differences' => $differences,
            'differences_count' => count($differences)
        ];
    }

    private function calculatePeriodStats(array $config): array
    {
        $startDate = isset($config['date_from']) ? 
            Carbon::parse($config['date_from']) : 
            now()->subDays(30);
        
        $endDate = isset($config['date_to']) ? 
            Carbon::parse($config['date_to']) : 
            now();

        $period = $config['period'];
        
        $format = match($period) {
            'day' => '%Y-%m-%d',
            'week' => '%Y-%u',
            'month' => '%Y-%m',
            'year' => '%Y',
            default => '%Y-%m-%d'
        };

        return QuoteHistory::betweenDates($startDate, $endDate)
            ->selectRaw("
                DATE_FORMAT(created_at, '{$format}') as period,
                COUNT(*) as total_actions,
                COUNT(DISTINCT quote_id) as quotes_affected,
                COUNT(DISTINCT user_id) as active_users,
                SUM(CASE WHEN action = 'status_changed' THEN 1 ELSE 0 END) as status_changes
            ")
            ->groupBy('period')
            ->orderBy('period')
            ->get()
            ->toArray();
    }
}