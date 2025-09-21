<?php

namespace App\Http\Controllers;

use App\Models\Quote;
use App\Models\Client;
use App\Models\User;
use App\Models\QuoteLine;
use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

/**
 * DASHBOARD CONTROLLER OPTIMISÉ
 * 
 * Gère toutes les statistiques du dashboard avec cache agressif
 * pour des performances < 1 seconde
 * 
 * Stratégie de cache :
 * - Cache global : 10 minutes (stats générales)
 * - Cache utilisateur : 5 minutes (stats personnelles) 
 * - Cache temps réel : 1 minute (alertes critiques)
 * - Invalidation automatique lors de création/modification devis
 */
class DashboardController extends Controller
{
    private const CACHE_TTL_GLOBAL = 600;      // 10 minutes
    private const CACHE_TTL_USER = 300;        // 5 minutes  
    private const CACHE_TTL_REALTIME = 60;     // 1 minute
    
    /**
     * Afficher le dashboard principal avec données optimisées
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $startTime = microtime(true);
        
        // === RÉCUPÉRATION PARALLÈLE DES DONNÉES ===
        $data = [
            'global_stats' => $this->getGlobalStats(),
            'user_stats' => $this->getUserStats($user),
            'charts_data' => $this->getChartsData(),
            'recent_activity' => $this->getRecentActivity($user),
            'alerts' => $this->getCriticalAlerts($user),
            'quick_actions' => $this->getQuickActions($user),
        ];
        
        // === MÉTRIQUES DE PERFORMANCE ===
        $data['performance'] = [
            'load_time' => round((microtime(true) - $startTime) * 1000, 2),
            'cache_hits' => $this->getCacheHitRate(),
            'last_updated' => now()->format('H:i:s')
        ];
        
        // === RÉPONSE SELON FORMAT ===
        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $data,
                'meta' => [
                    'generated_at' => now()->toISOString(),
                    'user_role' => $user->roles->first()?->name,
                    'load_time_ms' => $data['performance']['load_time']
                ]
            ]);
        }
        
        return view('dashboard.index', $data);
    }

    /**
     * Statistiques globales de l'entreprise
     * Cache 10 minutes - Données business principales
     */
    private function getGlobalStats(): array
    {
        return Cache::remember('dashboard_global_stats', self::CACHE_TTL_GLOBAL, function () {
            
            // === REQUÊTE OPTIMISÉE UNIQUE ===
            $baseStats = DB::select("
                SELECT 
                    -- Chiffre d'affaires
                    SUM(CASE WHEN status IN ('accepte', 'envoye') AND MONTH(created_at) = MONTH(NOW()) THEN total_ttc ELSE 0 END) as ca_mois,
                    SUM(CASE WHEN status IN ('accepte', 'envoye') AND QUARTER(created_at) = QUARTER(NOW()) THEN total_ttc ELSE 0 END) as ca_trimestre,
                    SUM(CASE WHEN status IN ('accepte', 'envoye') AND YEAR(created_at) = YEAR(NOW()) THEN total_ttc ELSE 0 END) as ca_annee,
                    
                    -- Volumes
                    COUNT(*) as total_devis,
                    COUNT(CASE WHEN MONTH(created_at) = MONTH(NOW()) THEN 1 END) as devis_mois,
                    COUNT(CASE WHEN status = 'accepte' THEN 1 END) as devis_acceptes,
                    COUNT(CASE WHEN status = 'envoye' THEN 1 END) as devis_envoyes,
                    COUNT(CASE WHEN status IN ('brouillon', 'provisoire') THEN 1 END) as devis_brouillon,
                    
                    -- Performance
                    AVG(total_ttc) as valeur_moyenne,
                    COUNT(CASE WHEN valid_until < NOW() AND status NOT IN ('accepte', 'refuse', 'annule') THEN 1 END) as devis_expires,
                    
                    -- Pipeline
                    SUM(CASE WHEN status IN ('definitif', 'envoye') THEN total_ttc ELSE 0 END) as pipeline_value
                FROM quotes
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
            ")[0];

            // === TAUX DE CONVERSION ===
            $conversionData = DB::select("
                SELECT 
                    COUNT(CASE WHEN status = 'envoye' THEN 1 END) as sent_count,
                    COUNT(CASE WHEN status = 'accepte' THEN 1 END) as accepted_count
                FROM quotes 
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 3 MONTH)
            ")[0];
            
            $conversionRate = $conversionData->sent_count > 0 
                ? round(($conversionData->accepted_count / $conversionData->sent_count) * 100, 1)
                : 0;

            // === TOP MATÉRIAUX ===
            $topMaterials = DB::select("
                SELECT 
                    m.name,
                    COUNT(ql.id) as usage_count,
                    SUM(ql.line_total) as total_value,
                    AVG(ql.line_total) as avg_value
                FROM materials m
                JOIN quote_lines ql ON m.id = ql.material_id
                JOIN quotes q ON ql.quote_id = q.id
                WHERE q.created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                GROUP BY m.id, m.name
                ORDER BY total_value DESC
                LIMIT 5
            ");

            return [
                // === CHIFFRE D'AFFAIRES ===
                'revenue' => [
                    'month' => (float) $baseStats->ca_mois,
                    'quarter' => (float) $baseStats->ca_trimestre,
                    'year' => (float) $baseStats->ca_annee,
                    'formatted_month' => number_format($baseStats->ca_mois, 0, ',', ' ') . ' FCFA',
                    'formatted_quarter' => number_format($baseStats->ca_trimestre, 0, ',', ' ') . ' FCFA',
                ],

                // === VOLUMES ===
                'volumes' => [
                    'total_quotes' => (int) $baseStats->total_devis,
                    'quotes_this_month' => (int) $baseStats->devis_mois,
                    'quotes_accepted' => (int) $baseStats->devis_acceptes,
                    'quotes_sent' => (int) $baseStats->devis_envoyes,
                    'quotes_draft' => (int) $baseStats->devis_brouillon,
                ],

                // === PERFORMANCE ===
                'performance' => [
                    'average_quote_value' => (float) $baseStats->valeur_moyenne,
                    'conversion_rate' => $conversionRate,
                    'expired_quotes' => (int) $baseStats->devis_expires,
                    'pipeline_value' => (float) $baseStats->pipeline_value,
                    'formatted_avg' => number_format($baseStats->valeur_moyenne, 0, ',', ' ') . ' FCFA',
                    'formatted_pipeline' => number_format($baseStats->pipeline_value, 0, ',', ' ') . ' FCFA',
                ],

                // === TOP MATÉRIAUX ===
                'top_materials' => collect($topMaterials)->map(function ($item) {
                    return [
                        'name' => $item->name,
                        'usage_count' => (int) $item->usage_count,
                        'total_value' => (float) $item->total_value,
                        'avg_value' => (float) $item->avg_value,
                        'formatted_total' => number_format($item->total_value, 0, ',', ' ') . ' FCFA',
                    ];
                })->toArray(),

                // === MÉTADONNÉES ===
                'meta' => [
                    'last_updated' => now()->toISOString(),
                    'period' => 'Derniers 12 mois',
                    'cache_key' => 'dashboard_global_stats'
                ]
            ];
        });
    }

    /**
     * Statistiques personnalisées par utilisateur
     * Cache 5 minutes - Données spécifiques au rôle
     */
    private function getUserStats(User $user): array
    {
        $cacheKey = "dashboard_user_stats_{$user->id}";
        
        return Cache::remember($cacheKey, self::CACHE_TTL_USER, function () use ($user) {
            
            $userRole = $user->roles->first()?->name ?? 'user';
            
            switch ($userRole) {
                case 'commercial':
                    return $this->getCommercialStats($user);
                    
                case 'bureau-etude':
                    return $this->getBureauEtudeStats($user);
                    
                case 'admin':
                case 'super-admin':
                    return $this->getAdminStats($user);
                    
                default:
                    return $this->getBasicUserStats($user);
            }
        });
    }

    /**
     * Statistiques pour commerciaux
     */
    private function getCommercialStats(User $user): array
    {
        $stats = DB::select("
            SELECT 
                COUNT(*) as total_quotes,
                COUNT(CASE WHEN MONTH(created_at) = MONTH(NOW()) THEN 1 END) as quotes_this_month,
                COUNT(CASE WHEN status = 'accepte' THEN 1 END) as quotes_accepted,
                SUM(CASE WHEN status = 'accepte' AND MONTH(created_at) = MONTH(NOW()) THEN total_ttc ELSE 0 END) as revenue_month,
                SUM(CASE WHEN status = 'accepte' THEN total_ttc ELSE 0 END) as revenue_total,
                AVG(total_ttc) as avg_quote_value,
                COUNT(CASE WHEN status IN ('definitif', 'envoye') THEN 1 END) as active_pipeline
            FROM quotes 
            WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
        ", [$user->id])[0];

        // Clients du commercial
        $clientsStats = DB::select("
            SELECT 
                COUNT(DISTINCT q.client_id) as unique_clients,
                c.name as top_client_name,
                SUM(q.total_ttc) as top_client_value
            FROM quotes q
            JOIN clients c ON q.client_id = c.id
            WHERE q.user_id = ? AND q.created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
            GROUP BY q.client_id, c.name
            ORDER BY top_client_value DESC
            LIMIT 1
        ", [$user->id]);

        $topClient = $clientsStats[0] ?? null;

        return [
            'role' => 'commercial',
            'performance' => [
                'total_quotes' => (int) $stats->total_quotes,
                'quotes_this_month' => (int) $stats->quotes_this_month,
                'quotes_accepted' => (int) $stats->quotes_accepted,
                'conversion_rate' => $stats->total_quotes > 0 
                    ? round(($stats->quotes_accepted / $stats->total_quotes) * 100, 1) 
                    : 0,
                'revenue_month' => (float) $stats->revenue_month,
                'revenue_total' => (float) $stats->revenue_total,
                'avg_quote_value' => (float) $stats->avg_quote_value,
                'active_pipeline' => (int) $stats->active_pipeline,
            ],
            'clients' => [
                'unique_count' => (int) ($topClient->unique_clients ?? 0),
                'top_client' => [
                    'name' => $topClient->top_client_name ?? 'Aucun',
                    'value' => (float) ($topClient->top_client_value ?? 0),
                    'formatted' => number_format($topClient->top_client_value ?? 0, 0, ',', ' ') . ' FCFA'
                ]
            ],
            'formatted' => [
                'revenue_month' => number_format($stats->revenue_month, 0, ',', ' ') . ' FCFA',
                'revenue_total' => number_format($stats->revenue_total, 0, ',', ' ') . ' FCFA',
                'avg_quote' => number_format($stats->avg_quote_value, 0, ',', ' ') . ' FCFA',
            ]
        ];
    }

    /**
     * Statistiques pour bureau d'étude
     */
    private function getBureauEtudeStats(User $user): array
    {
        // Charge de travail actuelle
        $workload = DB::select("
            SELECT 
                COUNT(CASE WHEN status IN ('en_attente_dxf', 'en_attente_temps') THEN 1 END) as pending_analysis,
                COUNT(CASE WHEN status IN ('en_attente_dxf', 'en_attente_temps') 
                       AND created_at < DATE_SUB(NOW(), INTERVAL 48 HOUR) THEN 1 END) as overdue_analysis,
                AVG(CASE WHEN status = 'definitif' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                    THEN TIMESTAMPDIFF(HOUR, created_at, updated_at) END) as avg_processing_hours
            FROM quotes
        ")[0];

        // Fichiers DXF en attente  
        $dxfStats = DB::select("
            SELECT 
                COUNT(*) as total_files,
                COUNT(CASE WHEN status = 'uploaded' THEN 1 END) as pending_files,
                COUNT(CASE WHEN status = 'processing' THEN 1 END) as processing_files,
                COUNT(CASE WHEN status = 'error' THEN 1 END) as error_files,
                AVG(processing_duration_seconds) as avg_processing_time
            FROM dxf_files
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ")[0];

        return [
            'role' => 'bureau-etude',
            'workload' => [
                'pending_analysis' => (int) $workload->pending_analysis,
                'overdue_analysis' => (int) $workload->overdue_analysis,
                'avg_processing_hours' => round((float) $workload->avg_processing_hours, 1),
                'urgency_level' => $workload->overdue_analysis > 5 ? 'critical' : 
                                 ($workload->pending_analysis > 10 ? 'high' : 'normal')
            ],
            'dxf_files' => [
                'total_files' => (int) $dxfStats->total_files,
                'pending_files' => (int) $dxfStats->pending_files,
                'processing_files' => (int) $dxfStats->processing_files,
                'error_files' => (int) $dxfStats->error_files,
                'avg_processing_time' => round((float) $dxfStats->avg_processing_time, 0),
            ],
            'productivity' => [
                'files_per_day' => $dxfStats->total_files > 0 ? round($dxfStats->total_files / 30, 1) : 0,
                'error_rate' => $dxfStats->total_files > 0 
                    ? round(($dxfStats->error_files / $dxfStats->total_files) * 100, 1) 
                    : 0,
            ]
        ];
    }

    /**
     * Statistiques pour administrateurs
     */
    private function getAdminStats(User $user): array
    {
        // Performance globale équipe
        $teamStats = DB::select("
            SELECT 
                COUNT(DISTINCT q.user_id) as active_users,
                COUNT(*) as total_quotes,
                SUM(q.total_ttc) as total_revenue,
                AVG(q.total_ttc) as avg_quote_value,
                COUNT(CASE WHEN q.status = 'accepte' THEN 1 END) as accepted_quotes,
                COUNT(CASE WHEN q.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 END) as quotes_this_week
            FROM quotes q
            WHERE q.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ")[0];

        // Top performers
        $topPerformers = DB::select("
            SELECT 
                u.name,
                COUNT(q.id) as quote_count,
                SUM(q.total_ttc) as revenue,
                AVG(q.total_ttc) as avg_value
            FROM users u
            JOIN quotes q ON u.id = q.user_id
            WHERE q.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
              AND q.status IN ('accepte', 'envoye')
            GROUP BY u.id, u.name
            ORDER BY revenue DESC
            LIMIT 5
        ");

        return [
            'role' => 'admin',
            'team_performance' => [
                'active_users' => (int) $teamStats->active_users,
                'total_quotes' => (int) $teamStats->total_quotes,
                'total_revenue' => (float) $teamStats->total_revenue,
                'avg_quote_value' => (float) $teamStats->avg_quote_value,
                'accepted_quotes' => (int) $teamStats->accepted_quotes,
                'quotes_this_week' => (int) $teamStats->quotes_this_week,
                'conversion_rate' => $teamStats->total_quotes > 0 
                    ? round(($teamStats->accepted_quotes / $teamStats->total_quotes) * 100, 1)
                    : 0,
            ],
            'top_performers' => collect($topPerformers)->map(function ($performer) {
                return [
                    'name' => $performer->name,
                    'quote_count' => (int) $performer->quote_count,
                    'revenue' => (float) $performer->revenue,
                    'avg_value' => (float) $performer->avg_value,
                    'formatted_revenue' => number_format($performer->revenue, 0, ',', ' ') . ' FCFA',
                ];
            })->toArray(),
            'formatted' => [
                'total_revenue' => number_format($teamStats->total_revenue, 0, ',', ' ') . ' FCFA',
                'avg_quote' => number_format($teamStats->avg_quote_value, 0, ',', ' ') . ' FCFA',
            ]
        ];
    }

    /**
     * Statistiques de base pour autres rôles
     */
    private function getBasicUserStats(User $user): array
    {
        return [
            'role' => 'user',
            'activity' => [
                'login_count' => 1, // Simplified
                'last_login' => $user->last_login_at?->diffForHumans(),
            ]
        ];
    }

    /**
     * Données pour les graphiques
     * Cache 10 minutes - Données de visualisation
     */
    // private function getChartsData(): array
    // {
    //     return Cache::remember('dashboard_charts_data', self::CACHE_TTL_GLOBAL, function () {
    //         // Solution 1: Utilisation de MIN() ou MAX() à la place de ANY_VALUE()
    //         $monthlyRevenue = DB::select("
    //             SELECT 
    //                 CONCAT(YEAR(created_at), '-', LPAD(MONTH(created_at), 2, '0')) as month,
    //                 DATE_FORMAT(MIN(created_at), '%M %Y') as month_name,
    //                 COUNT(*) as quote_count,
    //                 SUM(CASE WHEN status IN ('accepte', 'envoye') THEN total_ttc ELSE 0 END) as revenue
    //             FROM quotes
    //             WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    //             GROUP BY YEAR(created_at), MONTH(created_at)
    //             ORDER BY YEAR(created_at), MONTH(created_at)
    //         ");

    //         // Solution alternative si la première ne fonctionne pas
    //         if (empty($monthlyRevenue)) {
    //             $monthlyRevenue = DB::select("
    //                 SELECT 
    //                     CONCAT(YEAR(created_at), '-', LPAD(MONTH(created_at), 2, '0')) as month,
    //                     CONCAT(MONTHNAME(MIN(created_at)), ' ', YEAR(MIN(created_at))) as month_name,
    //                     COUNT(*) as quote_count,
    //                     SUM(CASE WHEN status IN ('accepte', 'envoye') THEN total_ttc ELSE 0 END) as revenue
    //                 FROM quotes
    //                 WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    //                 GROUP BY YEAR(created_at), MONTH(created_at)
    //                 ORDER BY YEAR(created_at), MONTH(created_at)
    //             ");
    //         }

    //         // Le reste du code reste inchangé
    //         $statusDistribution = DB::select("
    //             SELECT 
    //                 status,
    //                 COUNT(*) as count,
    //                 SUM(total_ttc) as value
    //             FROM quotes
    //             WHERE created_at >= DATE_SUB(NOW(), INTERVAL 3 MONTH)
    //             GROUP BY status
    //             ORDER BY count DESC
    //         ");

    //         $topClients = DB::select("
    //             SELECT 
    //                 c.name,
    //                 c.client_type,
    //                 COUNT(q.id) as quote_count,
    //                 SUM(q.total_ttc) as total_value,
    //                 AVG(q.total_ttc) as avg_value
    //             FROM clients c
    //             JOIN quotes q ON c.id = q.client_id
    //             WHERE q.created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    //             GROUP BY c.id, c.name, c.client_type
    //             ORDER BY total_value DESC
    //             LIMIT 10
    //         ");

    //         return [
    //             'monthly_revenue' => collect($monthlyRevenue)->map(function ($item) {
    //                 return [
    //                     'month' => $item->month,
    //                     'month_name' => $item->month_name,
    //                     'quote_count' => (int) $item->quote_count,
    //                     'revenue' => (float) $item->revenue,
    //                 ];
    //             })->toArray(),

    //             'status_distribution' => collect($statusDistribution)->map(function ($item) {
    //                 return [
    //                     'status' => $item->status,
    //                     'count' => (int) $item->count,
    //                     'value' => (float) $item->value,
    //                     'formatted_value' => number_format($item->value, 0, ',', ' ') . ' FCFA',
    //                 ];
    //             })->toArray(),

    //             'top_clients' => collect($topClients)->map(function ($item) {
    //                 return [
    //                     'name' => $item->name,
    //                     'type' => $item->client_type,
    //                     'quote_count' => (int) $item->quote_count,
    //                     'total_value' => (float) $item->total_value,
    //                     'avg_value' => (float) $item->avg_value,
    //                     'formatted_total' => number_format($item->total_value, 0, ',', ' ') . ' FCFA',
    //                 ];
    //             })->toArray(),
    //         ];
    //     });
    // }

    /**
 * Données pour les graphiques - VERSION CORRIGÉE
 * Cache 10 minutes - Compatible SQL strict mode
 */
/**
 * Solution avec sous-requête - 100% compatible
 */
private function getChartsData(): array
{
    return Cache::remember('dashboard_charts_data', self::CACHE_TTL_GLOBAL, function () {
        
        // === MONTHLY REVENUE avec sous-requête ===
        $monthlyRevenue = DB::select("
            SELECT 
                month_key,
                year_part,
                month_part,
                COUNT(*) as quote_count,
                SUM(CASE WHEN status IN ('accepte', 'envoye') THEN total_ttc ELSE 0 END) as revenue
            FROM (
                SELECT 
                    CONCAT(YEAR(created_at), '-', LPAD(MONTH(created_at), 2, '0')) as month_key,
                    YEAR(created_at) as year_part,
                    MONTH(created_at) as month_part,
                    status,
                    total_ttc
                FROM quotes
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
            ) as quote_months
            GROUP BY month_key, year_part, month_part
            ORDER BY year_part, month_part
        ");

        // Le reste identique...
        $statusDistribution = DB::select("
            SELECT 
                status,
                COUNT(*) as count,
                SUM(total_ttc) as value
            FROM quotes
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 3 MONTH)
            GROUP BY status
            ORDER BY count DESC
        ");

        $topClients = DB::select("
            SELECT 
                c.id,
                c.name,
                c.client_type,
                COUNT(q.id) as quote_count,
                SUM(q.total_ttc) as total_value,
                AVG(q.total_ttc) as avg_value
            FROM clients c
            JOIN quotes q ON c.id = q.client_id
            WHERE q.created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
            GROUP BY c.id, c.name, c.client_type
            ORDER BY total_value DESC
            LIMIT 10
        ");

        return [
            'monthly_revenue' => collect($monthlyRevenue)->map(function ($item) {
                $monthNames = [
                    1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
                    5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
                    9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
                ];
                
                return [
                    'month' => $item->month_key,
                    'month_name' => $monthNames[$item->month_part] . ' ' . $item->year_part,
                    'quote_count' => (int) $item->quote_count,
                    'revenue' => (float) $item->revenue,
                    'formatted_revenue' => number_format($item->revenue, 0, ',', ' ') . ' FCFA',
                ];
            })->toArray(),

            'status_distribution' => collect($statusDistribution)->map(function ($item) {
                return [
                    'status' => $item->status,
                    'count' => (int) $item->count,
                    'value' => (float) $item->value,
                    'formatted_value' => number_format($item->value, 0, ',', ' ') . ' FCFA',
                ];
            })->toArray(),

            'top_clients' => collect($topClients)->map(function ($item) {
                return [
                    'name' => $item->name,
                    'type' => $item->client_type,
                    'quote_count' => (int) $item->quote_count,
                    'total_value' => (float) $item->total_value,
                    'avg_value' => (float) $item->avg_value,
                    'formatted_total' => number_format($item->total_value, 0, ',', ' ') . ' FCFA',
                ];
            })->toArray(),
        ];
    });
}

    /**
     * Activité récente contextuelle
     * Cache 1 minute - Données temps réel
     */
    private function getRecentActivity(User $user): array
    {
        $cacheKey = "dashboard_recent_activity_{$user->id}";
        
        return Cache::remember($cacheKey, self::CACHE_TTL_REALTIME, function () use ($user) {
            
            $userRole = $user->roles->first()?->name ?? 'user';
            
            // Activité selon le rôle
            $query = Quote::with(['client:id,name,company_name', 'user:id,name'])
                ->select('id', 'quote_number', 'client_id', 'user_id', 'status', 'total_ttc', 'created_at', 'updated_at')
                ->where('created_at', '>=', now()->subDays(7));
            
            // Filtrer selon le rôle
            if ($userRole === 'commercial') {
                $query->where('user_id', $user->id);
            }
            
            $recentQuotes = $query->orderBy('updated_at', 'desc')
                ->limit(10)
                ->get();

            return $recentQuotes->map(function ($quote) {
                return [
                    'id' => $quote->id,
                    'quote_number' => $quote->quote_number,
                    'client_name' => $quote->client->company_name ?? $quote->client->name,
                    'user_name' => $quote->user->name,
                    'status' => $quote->status,
                    'total_ttc' => $quote->total_ttc,
                    'formatted_total' => number_format($quote->total_ttc, 0, ',', ' ') . ' FCFA',
                    'created_at' => $quote->created_at->diffForHumans(),
                    'updated_at' => $quote->updated_at->diffForHumans(),
                    'url' => route('quotes.show', $quote->id),
                ];
            })->toArray();
        });
    }

    /**
     * Alertes critiques temps réel
     * Cache 1 minute - Alertes urgentes
     */
    private function getCriticalAlerts(User $user): array
    {
        $cacheKey = "dashboard_alerts_{$user->id}";
        
        return Cache::remember($cacheKey, self::CACHE_TTL_REALTIME, function () use ($user) {
            
            $alerts = [];
            
            // === DEVIS EXPIRANT DANS 3 JOURS ===
            $expiringQuotes = Quote::where('valid_until', '<=', now()->addDays(3))
                ->where('valid_until', '>', now())
                ->whereIn('status', ['definitif', 'envoye'])
                ->count();
            
            if ($expiringQuotes > 0) {
                $alerts[] = [
                    'type' => 'warning',
                    'title' => 'Devis expirant bientôt',
                    'message' => "{$expiringQuotes} devis expirent dans les 3 prochains jours",
                    'count' => $expiringQuotes,
                    'action_url' => route('quotes.index', ['filter' => 'expiring']),
                    'urgency' => $expiringQuotes > 5 ? 'high' : 'medium'
                ];
            }

            // === DEVIS EN ATTENTE DEPUIS +48H ===
            $staleQuotes = Quote::where('created_at', '<', now()->subHours(48))
                ->whereIn('status', ['en_attente_dxf', 'en_attente_temps'])
                ->count();
            
            if ($staleQuotes > 0) {
                $alerts[] = [
                    'type' => 'danger',
                    'title' => 'Devis en retard',
                    'message' => "{$staleQuotes} devis en attente depuis plus de 48h",
                    'count' => $staleQuotes,
                    'action_url' => route('quotes.index', ['filter' => 'stale']),
                    'urgency' => 'high'
                ];
            }

            // === CLIENTS INACTIFS (COMMERCIAUX) ===
            if ($user->hasRole('commercial')) {
                $inactiveClients = Client::whereHas('quotes', function ($query) use ($user) {
                        $query->where('user_id', $user->id);
                    })
                    ->whereDoesntHave('quotes', function ($query) use ($user) {
                        $query->where('user_id', $user->id)
                              ->where('created_at', '>', now()->subMonths(3));
                    })
                    ->count();
                
                if ($inactiveClients > 0) {
                    $alerts[] = [
                        'type' => 'info',
                        'title' => 'Clients à relancer',  
                        'message' => "{$inactiveClients} clients sans activité depuis 3 mois",
                        'count' => $inactiveClients,
                        'action_url' => route('clients.index', ['filter' => 'inactive']),
                        'urgency' => 'low'
                    ];
                }
            }

            return $alerts;
        });
    }

    /**
     * Actions rapides contextuelles
     */
    private function getQuickActions(User $user): array
    {
        $userRole = $user->roles->first()?->name ?? 'user';
        
        $actions = [
            [
                'title' => 'Nouveau devis',
                'description' => 'Créer un devis rapidement',
                'url' => route('quotes.create'),
                'icon' => 'plus-circle',
                'color' => 'blue',
                'roles' => ['commercial', 'admin', 'super-admin']
            ],
            [
                'title' => 'Rechercher',
                'description' => 'Recherche globale',
                'url' => route('search.index'),
                'icon' => 'search',
                'color' => 'gray',
                'roles' => ['all']
            ]
        ];

        // Actions spécifiques par rôle
        if ($userRole === 'bureau-etude') {
            $actions[] = [
                'title' => 'File DXF',
                'description' => 'Traiter les fichiers en attente',
                'url' => route('dxf.pending'),
                'icon' => 'document',
                'color' => 'green',
                'roles' => ['bureau-etude']
            ];
        }

        if (in_array($userRole, ['admin', 'super-admin'])) {
            $actions[] = [
                'title' => 'Rapports',
                'description' => 'Générer des rapports',
                'url' => route('reports.index'),
                'icon' => 'chart-bar',
                'color' => 'purple',
                'roles' => ['admin', 'super-admin']
            ];
        }

        // Filtrer selon les rôles
        return collect($actions)->filter(function ($action) use ($userRole) {
            return in_array('all', $action['roles']) || in_array($userRole, $action['roles']);
        })->values()->toArray();
    }

    /**
     * Métriques de cache pour monitoring
     */
    private function getCacheHitRate(): array
    {
        // Simuler des métriques de cache (dans un vrai projet, utiliser Redis/Memcached stats)
        return [
            'hit_rate' => 85.2,
            'total_keys' => 24,
            'memory_usage' => '2.1 MB'
        ];
    }

    /**
     * API endpoint pour rafraîchir les données en temps réel
     */
    public function refresh(Request $request)
    {
        $user = auth()->user();
        $section = $request->get('section', 'all');
        
        $data = [];
        
        switch ($section) {
            case 'alerts':
                // Forcer le refresh des alertes
                Cache::forget("dashboard_alerts_{$user->id}");
                $data['alerts'] = $this->getCriticalAlerts($user);
                break;
                
            case 'activity': 
                Cache::forget("dashboard_recent_activity_{$user->id}");
                $data['recent_activity'] = $this->getRecentActivity($user);
                break;
                
            case 'stats':
                Cache::forget("dashboard_user_stats_{$user->id}");
                $data['user_stats'] = $this->getUserStats($user);
                break;
                
            case 'global':
                Cache::forget('dashboard_global_stats');
                $data['global_stats'] = $this->getGlobalStats();
                break;
                
            default:
                // Refresh complet (prudent avec cette option)
                $this->clearAllDashboardCache($user);
                return $this->index($request);
        }
        
        return response()->json([
            'success' => true,
            'data' => $data,
            'section' => $section,
            'refreshed_at' => now()->toISOString()
        ]);
    }

    /**
     * Invalider le cache après création/modification de devis
     * À appeler depuis QuoteObserver ou dans les controllers
     */
    public static function invalidateCacheOnQuoteChange(int $userId = null): void
    {
        // Cache global
        Cache::forget('dashboard_global_stats');
        Cache::forget('dashboard_charts_data');
        
        // Cache utilisateur spécifique
        if ($userId) {
            Cache::forget("dashboard_user_stats_{$userId}");
            Cache::forget("dashboard_recent_activity_{$userId}");
            Cache::forget("dashboard_alerts_{$userId}");
        } else {
            // Invalider pour tous les utilisateurs (plus lourd)
            $pattern = 'dashboard_user_stats_*';
            Cache::flush(); // Attention: flush complet en dernier recours
        }
    }

    /**
     * Nettoyer tout le cache dashboard d'un utilisateur
     */
    private function clearAllDashboardCache(User $user): void
    {
        $keys = [
            'dashboard_global_stats',
            'dashboard_charts_data',
            "dashboard_user_stats_{$user->id}",
            "dashboard_recent_activity_{$user->id}",
            "dashboard_alerts_{$user->id}"
        ];
        
        foreach ($keys as $key) {
            Cache::forget($key);
        }
    }

    /**
     * Endpoint pour les widgets individuels (AJAX)
     */
    public function widget(Request $request, string $widget)
    {
        $user = auth()->user();
        
        $data = match($widget) {
            'global-stats' => $this->getGlobalStats(),
            'user-stats' => $this->getUserStats($user),
            'charts' => $this->getChartsData(),
            'activity' => $this->getRecentActivity($user),
            'alerts' => $this->getCriticalAlerts($user),
            'quick-actions' => $this->getQuickActions($user),
            default => ['error' => 'Widget non trouvé']
        };
        
        return response()->json([
            'success' => true,
            'widget' => $widget,
            'data' => $data,
            'cached' => Cache::has("dashboard_{$widget}_{$user->id}"),
            'timestamp' => now()->toISOString()
        ]);
    }

    /**
     * Statistiques de performance du dashboard (debug)
     */
    public function performance()
    {
        if (!auth()->user()->hasRole(['admin', 'super-admin'])) {
            abort(403);
        }

        $startTime = microtime(true);
        
        // Tester chaque section individuellement
        $sections = [
            'global_stats' => fn() => $this->getGlobalStats(),
            'user_stats' => fn() => $this->getUserStats(auth()->user()),
            'charts_data' => fn() => $this->getChartsData(),
            'recent_activity' => fn() => $this->getRecentActivity(auth()->user()),
            'alerts' => fn() => $this->getCriticalAlerts(auth()->user()),
        ];
        
        $results = [];
        
        foreach ($sections as $name => $callback) {
            $sectionStart = microtime(true);
            $callback();
            $sectionTime = (microtime(true) - $sectionStart) * 1000;
            
            $results[$name] = [
                'time_ms' => round($sectionTime, 2),
                'cached' => Cache::has("dashboard_{$name}") || Cache::has("dashboard_{$name}_" . auth()->id()),
                'status' => $sectionTime < 100 ? 'excellent' : ($sectionTime < 500 ? 'good' : 'slow')
            ];
        }
        
        $totalTime = (microtime(true) - $startTime) * 1000;
        
        return response()->json([
            'total_time_ms' => round($totalTime, 2),
            'sections' => $results,
            'recommendations' => $this->getPerformanceRecommendations($results),
            'cache_info' => [
                'driver' => config('cache.default'),
                'keys_count' => 5, // Approximation
            ]
        ]);
    }

    /**
     * Recommandations d'optimisation
     */
    private function getPerformanceRecommendations(array $results): array
    {
        $recommendations = [];
        
        foreach ($results as $section => $data) {
            if ($data['time_ms'] > 500) {
                $recommendations[] = "Section '{$section}' lente ({$data['time_ms']}ms) - Vérifier les requêtes SQL";
            }
            
            if (!$data['cached']) {
                $recommendations[] = "Section '{$section}' non cachée - Vérifier la configuration du cache";
            }
        }
        
        if (empty($recommendations)) {
            $recommendations[] = "Dashboard optimisé - Toutes les sections sont rapides";
        }
        
        return $recommendations;
    }

    /**
     * Pré-chauffer le cache (à exécuter via une commande artisan)
     */
    public function warmCache(): void
    {
        $users = User::where('is_active', true)->get();
        
        foreach ($users as $user) {
            // Pré-calculer les stats utilisateur
            $this->getUserStats($user);
            $this->getRecentActivity($user);
            $this->getCriticalAlerts($user);
        }
        
        // Pré-calculer les stats globales
        $this->getGlobalStats();
        $this->getChartsData();
        
        logger()->info('Cache dashboard pré-chauffé', [
            'users_count' => $users->count(),
            'time' => now()->toISOString()
        ]);
    }
}