<?php

namespace App\Http\Controllers;

use App\Models\Quote;
use App\Models\Client;
use App\Models\Material;
use App\Models\QuoteHistory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class ReportController extends Controller
{
    /**
     * Display main reports dashboard.
     */
    public function index(): View
    {
        // Rapports disponibles
        $availableReports = [
            'quotes' => [
                'title' => 'Rapports Devis',
                'description' => 'Analyse des devis par période, statut, client',
                'icon' => 'document-text',
                'url' => route('reports.quotes')
            ],
            'clients' => [
                'title' => 'Rapports Clients',
                'description' => 'Performance clients, évolution portefeuille',
                'icon' => 'users',
                'url' => route('reports.clients')
            ],
            'financial' => [
                'title' => 'Rapports Financiers',
                'description' => 'Chiffre d\'affaires, rentabilité, tendances',
                'icon' => 'chart-bar',
                'url' => route('reports.financial')
            ],
            'materials' => [
                'title' => 'Rapports Matériaux',
                'description' => 'Utilisation matériaux, évolution prix',
                'icon' => 'cube',
                'url' => route('materials.index')
            ],
            'operations' => [
                'title' => 'Rapports Opérationnels',
                'description' => 'Temps laser, capacité, productivité',
                'icon' => 'cog',
                'url' => '#'
            ]
        ];

        // Cache des statistiques rapides (5 minutes)
        $quickStats = Cache::remember('dashboard_quick_stats', 300, function () {
            return [
                'total_quotes_month' => Quote::whereMonth('created_at', now()->month)
                    ->whereYear('created_at', now()->year)
                    ->count(),
                'revenue_month' => Quote::whereMonth('accepted_at', now()->month)
                    ->whereYear('accepted_at', now()->year)
                    ->where('status', 'accepte')
                    ->sum('total_ttc'),
                'active_clients' => Client::has('quotes')->count(),
                'conversion_rate' => $this->calculateConversionRate()
            ];
        });

        return view('reports.index', compact('availableReports', 'quickStats'));
    }

    /**
     * Financial reports.
     */
public function financial(Request $request): View
{
    $filters = $request->validate([
        'period' => 'nullable|in:30,90,365,custom',
        'start_date' => 'nullable|date',
        'end_date' => 'nullable|date|after_or_equal:start_date',
        'include_pending' => 'nullable|boolean',
        'group_by' => 'nullable|in:day,week,month'
    ]);

    // Déterminer la période
    [$startDate, $endDate] = $this->getPeriodDates($filters);

    // Fonction de conversion récursive pour garantir des tableaux
    $convertToArray = function($data) use (&$convertToArray) {
        if (is_object($data)) {
            $data = (array) $data;
        }
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = $convertToArray($value);
            }
        }
        return $data;
    };

    // Génération des données du rapport avec conversion garantie
    $reportData = [
        'summary' => $convertToArray($this->getRevenueSummary($startDate, $endDate, $filters)),
        'revenue_evolution' => $convertToArray($this->getRevenueEvolution($startDate, $endDate, $filters)),
        'profitability' => $convertToArray($this->getProfitabilityAnalysis($startDate, $endDate, $filters)),
        'payment_analysis' => $convertToArray($this->getPaymentAnalysis($startDate, $endDate, $filters)),
        'forecasting' => $convertToArray($this->getRevenueForecasting($startDate, $endDate, $filters))
    ];

    return view('reports.financial', compact('reportData', 'filters', 'startDate', 'endDate'));
}

    /**
     * Export report data.
     */
    public function export(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'report_type' => 'required|in:quotes,clients,financial,materials,operations',
            'format' => 'required|in:excel,csv,pdf',
            'filters' => 'nullable|array',
            'include_charts' => 'nullable|boolean'
        ]);

        try {
            // Générer l'export selon le type
            $exportData = $this->generateExportData($validated);

            // Simuler la génération d'export (à implémenter avec Laravel Excel)
            $filename = $exportData['filename'] ?? 'export-' . now()->format('Y-m-d-H-i-s') . '.xlsx';

            return response()->json([
                'success' => true,
                'message' => 'Export généré avec succès',
                'download_url' => '#', // URL temporaire de téléchargement
                'filename' => $filename
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'export: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Helper methods for data retrieval.
     */
    private function getPeriodDates(array $filters): array
    {
        if (($filters['period'] ?? null) === 'custom' && isset($filters['start_date'], $filters['end_date'])) {
            return [
                Carbon::parse($filters['start_date']),
                Carbon::parse($filters['end_date'])
            ];
        }

        $days = match($filters['period'] ?? '30') {
            '90' => 90,
            '365' => 365,
            default => 30
        };

        return [now()->subDays($days), now()];
    }

    private function getRevenueSummary(Carbon $startDate, Carbon $endDate, array $filters): array
    {
        // Requête de base pour les devis acceptés
        $acceptedQuery = Quote::whereBetween('accepted_at', [$startDate, $endDate])
            ->where('status', 'accepte');

        // Requête pour les devis en attente
        $pendingQuery = Quote::whereIn('status', ['definitif', 'envoye']);

        if (!empty($filters['include_pending'])) {
            $pendingQuery->whereBetween('created_at', [$startDate, $endDate]);
        }

        $acceptedQuotes = $acceptedQuery->get();
        $pendingQuotes = $pendingQuery->get();

        // Calcul de la croissance
        $growthRate = $this->calculateGrowthRate($startDate, $endDate);

        return [
            'confirmed_revenue' => $acceptedQuotes->sum('total_ttc'),
            'pending_revenue' => $pendingQuotes->sum('total_ttc'),
            'average_quote_value' => $acceptedQuotes->avg('total_ttc') ?? 0,
            'total_quotes' => $acceptedQuotes->count(),
            'growth_rate' => $growthRate,
            'pending_value' => $pendingQuotes->sum('total_ttc')
        ];
    }

    private function getRevenueEvolution(Carbon $startDate, Carbon $endDate, array $filters): array
    {
        $groupBy = $filters['group_by'] ?? 'day';
        
        $format = match($groupBy) {
            'week' => '%Y-%u',
            'month' => '%Y-%m',
            default => '%Y-%m-%d'
        };

        // Revenus confirmés
        $confirmedRevenue = Quote::whereBetween('accepted_at', [$startDate, $endDate])
            ->where('status', 'accepte')
            ->selectRaw("
                DATE_FORMAT(accepted_at, '{$format}') as period,
                SUM(total_ttc) as confirmed_revenue
            ")
            ->groupBy('period')
            ->orderBy('period')
            ->get()
            ->keyBy('period');

        // Revenus en attente
        $pendingRevenue = Quote::whereIn('status', ['definitif', 'envoye'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw("
                DATE_FORMAT(created_at, '{$format}') as period,
                SUM(total_ttc) as pending_revenue
            ")
            ->groupBy('period')
            ->orderBy('period')
            ->get()
            ->keyBy('period');

        // Fusionner les données
        $allPeriods = $confirmedRevenue->keys()->merge($pendingRevenue->keys())->unique()->sort();
        
        return $allPeriods->map(function ($period) use ($confirmedRevenue, $pendingRevenue) {
            return [
                'period' => $period,
                'confirmed_revenue' => $confirmedRevenue->get($period)?->confirmed_revenue ?? 0,
                'pending_revenue' => $pendingRevenue->get($period)?->pending_revenue ?? 0
            ];
        })->values()->toArray();
    }

    private function getProfitabilityAnalysis(Carbon $startDate, Carbon $endDate, array $filters): array
    {
        $quotes = Quote::whereBetween('accepted_at', [$startDate, $endDate])
            ->where('status', 'accepte')
            ->get();

        if ($quotes->isEmpty()) {
            return [
                'profit_margin' => 0,
                'gross_profit' => 0,
                'total_revenue' => 0,
                'average_margin' => 0
            ];
        }

        $totalRevenue = $quotes->sum('total_ttc');
        
        // Calcul basique de la marge (estimation)
        // En réalité, il faudrait les coûts réels de production
        $estimatedCosts = $quotes->sum(function ($quote) {
            // Estimation des coûts : matériau + temps laser + overhead (30%)
            $materialCost = $quote->quoteLines->sum(function ($line) {
                return ($line->unit_price * $line->quantity) + $line->cutting_fee;
            });
            
            $laserCost = ($quote->laser_time_seconds ?? 0) * 10; // 10 FCFA/seconde
            $overheadCost = ($materialCost + $laserCost) * 0.30; // 30% d'overhead
            
            return $materialCost + $laserCost + $overheadCost;
        });

        $grossProfit = $totalRevenue - $estimatedCosts;
        $profitMargin = $totalRevenue > 0 ? ($grossProfit / $totalRevenue) * 100 : 0;

        return [
            'profit_margin' => round($profitMargin, 1),
            'gross_profit' => $grossProfit,
            'total_revenue' => $totalRevenue,
            'estimated_costs' => $estimatedCosts,
            'average_margin' => $quotes->count() > 0 ? $profitMargin : 0
        ];
    }

    private function getPaymentAnalysis(Carbon $startDate, Carbon $endDate, array $filters): array
    {
        // Simulation des paiements récents (à adapter selon votre modèle de données)
        $recentPayments = Quote::whereBetween('accepted_at', [$startDate, $endDate])
            ->where('status', 'accepte')
            ->with('client')
            ->orderBy('accepted_at', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($quote) {
                return (object) [
                    'client_name' => $quote->client->company_name ?? 'Client inconnu',
                    'reference' => $quote->quote_number,
                    'amount' => $quote->total_ttc,
                    'date' => $quote->accepted_at?->format('d/m/Y') ?? 'N/A'
                ];
            });

        // Statistiques de paiement
        $avgPaymentDelay = 15; // À calculer selon vos données réelles
        $stats = [
            (object) [
                'label' => 'Délai moyen de paiement',
                'value' => $avgPaymentDelay,
                'description' => 'jours',
                'trend' => -2,
                'is_currency' => false,
                'is_percentage' => false
            ],
            (object) [
                'label' => 'Taux de recouvrement',
                'value' => 95.5,
                'description' => 'des créances',
                'trend' => 1.5,
                'is_currency' => false,
                'is_percentage' => true
            ]
        ];

        return [
            'recent_payments' => $recentPayments,
            'stats' => $stats
        ];
    }

    private function getRevenueForecasting(Carbon $startDate, Carbon $endDate, array $filters): array
    {
        // Calcul basique de prévision basé sur la tendance historique
        $monthlyAverage = Quote::where('status', 'accepte')
            ->where('accepted_at', '>=', now()->subMonths(6))
            ->selectRaw('MONTH(accepted_at) as month, SUM(total_ttc) as total')
            ->groupBy('month')
            ->get()
            ->avg('total') ?? 0;

        $growthRate = $this->calculateGrowthRate($startDate, $endDate) / 100;
        
        $forecasts = [];
        for ($i = 1; $i <= 6; $i++) {
            $projectedAmount = $monthlyAverage * (1 + ($growthRate * $i));
            $forecasts[] = (object) [
                'month' => now()->addMonths($i)->format('M Y'),
                'projected_amount' => max(0, $projectedAmount)
            ];
        }

        return $forecasts;
    }

    private function calculateConversionRate(): float
    {
        $total = Quote::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();
            
        $accepted = Quote::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->where('status', 'accepte')
            ->count();
        
        return $total > 0 ? ($accepted / $total) * 100 : 0;
    }

    private function calculateGrowthRate(Carbon $startDate, Carbon $endDate): float
    {
        $period = $startDate->diffInDays($endDate);
        $previousStart = $startDate->copy()->subDays($period);
        
        $currentRevenue = Quote::whereBetween('accepted_at', [$startDate, $endDate])
            ->where('status', 'accepte')
            ->sum('total_ttc');
            
        $previousRevenue = Quote::whereBetween('accepted_at', [$previousStart, $startDate])
            ->where('status', 'accepte')
            ->sum('total_ttc');
            
        if ($previousRevenue <= 0) {
            return $currentRevenue > 0 ? 100 : 0;
        }
        
        return (($currentRevenue - $previousRevenue) / $previousRevenue) * 100;
    }

    private function generateExportData(array $config): array
    {
        return match($config['report_type']) {
            'financial' => $this->exportFinancialData($config),
            'quotes' => $this->exportQuotesData($config),
            'clients' => $this->exportClientsData($config),
            default => []
        };
    }

    private function exportFinancialData(array $config): array
    {
        return [
            'headers' => ['Période', 'CA Confirmé', 'CA En Attente', 'Croissance %', 'Marge %'],
            'data' => [], // À implémenter selon le format souhaité
            'filename' => 'rapport-financier-' . now()->format('Y-m-d') . '.xlsx'
        ];
    }

    private function exportQuotesData(array $config): array
    {
        return [
            'headers' => ['Date', 'Client', 'Référence', 'Montant HT', 'Montant TTC', 'Statut'],
            'data' => [],
            'filename' => 'rapport-devis-' . now()->format('Y-m-d') . '.xlsx'
        ];
    }

    private function exportClientsData(array $config): array
    {
        return [
            'headers' => ['Client', 'Type', 'Ville', 'Nombre Devis', 'CA Total', 'Dernière Commande'],
            'data' => [],
            'filename' => 'rapport-clients-' . now()->format('Y-m-d') . '.xlsx'
        ];
    }

   /**
     * Quotes reports avec données réelles optimisées.
     */
    public function quotes(Request $request): View
    {
        // === VALIDATION ET TRAITEMENT DES FILTRES ===
        $filters = $request->validate([
            'period' => 'nullable|in:7,30,90,365,custom',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'status' => 'nullable|array',
            'status.*' => 'in:provisoire,en_attente_dxf,en_attente_temps,definitif,envoye,accepte,refuse,expire',
            'client_id' => 'nullable|exists:clients,id',
            'user_id' => 'nullable|exists:users,id',
            'group_by' => 'nullable|in:day,week,month,status,client,user'
        ]);

        // === DÉTERMINATION DES DATES DE LA PÉRIODE ===
        [$startDate, $endDate] = $this->getQuotesReportPeriod($filters);

        // === CONSTRUCTION DE LA REQUÊTE DE BASE OPTIMISÉE ===
        $baseQuery = Quote::with(['client:id,company_name,name,client_type', 'user:id,name'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereNotNull('user_id') // ← CORRIGÉ
            ->whereHas('user');

        // Application des filtres optionnels
        if (!empty($filters['status'])) {
            $baseQuery->whereIn('status', $filters['status']);
        }
        if (!empty($filters['client_id'])) {
            $baseQuery->where('client_id', $filters['client_id']);
        }
        if (!empty($filters['user_id'])) {
            $baseQuery->where('user_id', $filters['user_id']); // ← CORRIGÉ
        }

        // === RÉCUPÉRATION DES DONNÉES PRINCIPALES (UNE SEULE REQUÊTE) ===
        $quotes = $baseQuery->get();

        // === CALCUL DU RÉSUMÉ AVEC OPTIMISATION MÉMOIRE ===
        $summary = $this->calculateQuotesSummary($quotes, $startDate, $endDate);

        // === ÉVOLUTION TEMPORELLE DES DEVIS ===
        $evolution = $this->getQuotesEvolutionOptimized($startDate, $endDate, $filters);

        // === RÉPARTITION PAR STATUT (CALCULÉE À PARTIR DES DONNÉES EN MÉMOIRE) ===
        $byStatus = $quotes->groupBy('status')->map(function ($statusQuotes, $status) {
            return [
                'status' => $status,
                'label' => $this->getStatusLabel($status),
                'count' => $statusQuotes->count(),
                'total_value' => $statusQuotes->sum('total_ttc')
            ];
        })->values()->toArray();

        // === TOP CLIENTS (OPTIMISÉ AVEC GROUPBY ET AGRÉGATION) ===
        $byClient = $this->getTopClientsOptimized($quotes);

        // === PERFORMANCE PAR UTILISATEUR ===
        $byUser = $this->getUserPerformanceOptimized($quotes);

        // === ENTONNOIR DE CONVERSION (REQUÊTE SÉPARÉE OPTIMISÉE) ===
        $conversionFunnel = $this->getConversionFunnelOptimized($startDate, $endDate);

        // === ASSEMBLAGE DES DONNÉES FINALES ===
        $reportData = [
            'summary' => $summary,
            'evolution' => $evolution,
            'by_status' => $byStatus,
            'by_client' => $byClient,
            'by_user' => $byUser,
            'conversion_funnel' => $conversionFunnel
        ];

        // === DONNÉES POUR LES SELECTS (MISE EN CACHE POSSIBLE) ===
        $clients = Cache::remember('quotes_report_clients', 300, function () {
            return Client::select('id', 'company_name', 'name', 'client_type')
                ->whereHas('quotes')
                ->orderBy('company_name')
                ->get();
        });

        $users = Cache::remember('quotes_report_users', 300, function () {
            return User::select('users.id', 'users.name')
                ->join('quotes', 'users.id', '=', 'quotes.user_id') // ← CORRIGÉ
                ->whereNotNull('quotes.user_id') // ← CORRIGÉ
                ->distinct()
                ->orderBy('users.name')
                ->get();
        });

        \Log::info('📊 Données rapport devis:', [
            'evolution_count' => count($reportData['evolution']),
            'status_count' => count($reportData['by_status']),
            'evolution_sample' => array_slice($reportData['evolution'], 0, 3),
            'status_sample' => array_slice($reportData['by_status'], 0, 3)
        ]);

        return view('reports.quotes', compact('reportData', 'filters', 'clients', 'users', 'startDate', 'endDate'));
    }


    /********************** DEBUT BLOC DES STATS DES CLIENTS ***************/
        /**
         * Clients reports.
         */
        // public function clients(Request $request): View
        // {
        //     // Filtres simples
        //     $filters = $request->only(['period', 'start_date', 'end_date', 'client_type', 'city', 'min_quotes']);
            
        //     // Période par défaut
        //     $startDate = now()->subDays(30);
        //     $endDate = now();
            
        //     // Données de base pour éviter les erreurs
        //     $reportData = [
        //         'summary' => [
        //             'total_clients' => 0,
        //             'active_clients' => 0,
        //             'new_clients' => 0,
        //             'retention_rate' => 0,
        //             'average_quotes_per_client' => 0
        //         ],
        //         'top_clients' => [],
        //         'new_clients' => [],
        //         'client_retention' => [],
        //         'geographic_distribution' => [],
        //         'client_value_analysis' => [
        //             'vip' => [],
        //             'loyal' => [],
        //             'potential' => []
        //         ]
        //     ];
            
        //     return view('reports.clients', compact('reportData', 'filters', 'startDate', 'endDate'));
        // }   

        private function getTopClients(Carbon $startDate, Carbon $endDate, array $filters): array
        {
            $quotes = Quote::with('client')
                ->whereBetween('created_at', [$startDate, $endDate]);
            
            // Appliquer les filtres sur les clients
            if (!empty($filters['client_type']) || !empty($filters['city'])) {
                $quotes->whereHas('client', function($q) use ($filters) {
                    if (!empty($filters['client_type'])) {
                        $q->where('client_type', $filters['client_type']);
                    }
                    if (!empty($filters['city'])) {
                        $q->where('city', 'like', '%' . $filters['city'] . '%');
                    }
                });
            }
            
            return $this->getTopClientsOptimized($quotes->get());
        }

        public function clients(Request $request): View
        {
            // Filtres
            $filters = $request->only(['period', 'start_date', 'end_date', 'client_type', 'city', 'min_quotes']);
            
            // Déterminer la période
            [$startDate, $endDate] = $this->getPeriodDates($filters);
            
            // Génération des données du rapport
            $reportData = [
                'summary' => $this->getClientsSummary($startDate, $endDate, $filters),
                'top_clients' => $this->getTopClients($startDate, $endDate, $filters),
                'new_clients' => $this->getNewClients($startDate, $endDate, $filters),
                'client_retention' => $this->getClientRetention($startDate, $endDate, $filters),
                'geographic_distribution' => $this->getGeographicDistribution($startDate, $endDate, $filters),
                'client_value_analysis' => $this->getClientValueAnalysis($startDate, $endDate, $filters)
            ];

            return view('reports.clients', compact('reportData', 'filters', 'startDate', 'endDate'));
        }

        /**
         * Récupère le résumé des statistiques clients
         */
        private function getClientsSummary(Carbon $startDate, Carbon $endDate, array $filters): array
        {
            $query = Client::query();
            
            // Appliquer les filtres
            if (!empty($filters['client_type'])) {
                $query->where('client_type', $filters['client_type']);
            }
            if (!empty($filters['city'])) {
                $query->where('city', 'like', '%' . $filters['city'] . '%');
            }

            $totalClients = $query->count();
            
            // Clients actifs (ayant fait au moins un devis dans la période)
            $activeClients = Client::whereHas('quotes', function($q) use ($startDate, $endDate) {
                $q->whereBetween('created_at', [$startDate, $endDate]);
            })->count();
            
            // Nouveaux clients dans la période
            $newClients = Client::whereBetween('created_at', [$startDate, $endDate])->count();
            
            // Calcul du taux de rétention
            $previousPeriod = $startDate->diffInDays($endDate);
            $previousStart = $startDate->copy()->subDays($previousPeriod);
            
            $previousClients = Client::whereHas('quotes', function($q) use ($previousStart, $startDate) {
                $q->whereBetween('created_at', [$previousStart, $startDate]);
            })->pluck('id');
            
            $currentClients = Client::whereHas('quotes', function($q) use ($startDate, $endDate) {
                $q->whereBetween('created_at', [$startDate, $endDate]);
            })->pluck('id');
            
            $retainedClients = $previousClients->intersect($currentClients)->count();
            $retentionRate = $previousClients->count() > 0 ? ($retainedClients / $previousClients->count()) * 100 : 0;
            
            // Moyenne de devis par client
            $totalQuotes = Quote::whereBetween('created_at', [$startDate, $endDate])->count();
            $averageQuotesPerClient = $activeClients > 0 ? $totalQuotes / $activeClients : 0;

            return [
                'total_clients' => $totalClients,
                'active_clients' => $activeClients,
                'new_clients' => $newClients,
                'retention_rate' => round($retentionRate, 1),
                'average_quotes_per_client' => round($averageQuotesPerClient, 1)
            ];
        }



        /**
         * Récupère les nouveaux clients
         */
       private function getNewClients(Carbon $startDate, Carbon $endDate, array $filters): array
        {
            $query = Client::whereBetween('created_at', [$startDate, $endDate])
                ->selectRaw('
                    clients.*,
                    (SELECT COUNT(*) FROM quotes WHERE quotes.client_id = clients.id) as quotes_count
                ');

            // Appliquer les filtres
            if (!empty($filters['client_type'])) {
                $query->where('client_type', $filters['client_type']);
            }
            if (!empty($filters['city'])) {
                $query->where('city', 'like', '%' . $filters['city'] . '%');
            }

            return $query->orderBy('created_at', 'desc')
                        ->limit(10)
                        ->get()
                        ->map(function ($client) {
                            return [
                                'company_name' => $client->client_type === 'particulier' ? 
                                    $client->name : $client->company_name, // ✅ Corrigé
                                'client_code' => $client->client_code ?? 'N/A', // ✅ Corrigé
                                'created_at' => $client->created_at,
                                'quotes_count' => $client->quotes_count
                            ];
                        })
                        ->toArray();
        }

        /**
         * Récupère les données de rétention par période
         */
        private function getClientRetention(Carbon $startDate, Carbon $endDate, array $filters): array
        {
            $periods = [];
            $current = $startDate->copy();
            
            // Diviser la période en segments mensuels
            while ($current < $endDate) {
                $periodEnd = $current->copy()->addMonth()->min($endDate);
                
                $previousStart = $current->copy()->subMonth();
                $previousEnd = $current->copy();
                
                // Clients de la période précédente
                $previousClients = Client::whereHas('quotes', function($q) use ($previousStart, $previousEnd) {
                    $q->whereBetween('created_at', [$previousStart, $previousEnd]);
                })->pluck('id');
                
                // Clients de la période actuelle
                $currentClients = Client::whereHas('quotes', function($q) use ($current, $periodEnd) {
                    $q->whereBetween('created_at', [$current, $periodEnd]);
                })->pluck('id');
                
                $retained = $previousClients->intersect($currentClients)->count();
                $rate = $previousClients->count() > 0 ? ($retained / $previousClients->count()) * 100 : 0;
                
                $periods[] = [
                    'period' => $current->format('M Y'),
                    'rate' => round($rate, 1)
                ];
                
                $current = $periodEnd;
            }
            
            return $periods;
        }

        /**
         * Récupère la répartition géographique
         */
        /**
         * Récupère la répartition géographique
         */
        private function getGeographicDistribution(Carbon $startDate, Carbon $endDate, array $filters): array
        {
            $query = DB::table('clients')
                ->join('quotes', 'clients.id', '=', 'quotes.client_id')
                ->whereBetween('quotes.created_at', [$startDate, $endDate])
                ->selectRaw('
                    clients.city,
                    COUNT(DISTINCT clients.id) as count
                ')
                ->whereNotNull('clients.city')
                ->where('clients.city', '!=', '')
                ->groupBy('clients.city');

            // Appliquer les filtres
            if (!empty($filters['client_type'])) {
                $query->where('clients.client_type', $filters['client_type']);
            }

            return $query->orderBy('count', 'desc')
                ->limit(10)
                ->get()
                ->map(function($item) {  // ✅ Ajouter cette conversion
                    return [
                        'city' => $item->city,
                        'count' => $item->count
                    ];
                }) ->toArray();
        }

        /**
         * Analyse de la valeur client (VIP, fidèles, à potentiel)
         */
        private function getClientValueAnalysis(Carbon $startDate, Carbon $endDate, array $filters): array
        {
            // Récupérer tous les clients avec leurs métriques
            $clients = DB::table('clients')
                ->join('quotes', 'clients.id', '=', 'quotes.client_id')
                ->whereBetween('quotes.created_at', [$startDate, $endDate])
                ->selectRaw('
                    clients.id,
                    CASE 
                        WHEN clients.client_type = "particulier" THEN clients.name 
                        ELSE clients.company_name 
                    END as name, 
                    COUNT(quotes.id) as frequency,
                    SUM(quotes.total_ttc) as value,
                    MAX(quotes.created_at) as last_contact
                ')
                ->groupBy('clients.id', 'clients.name', 'clients.company_name', 'clients.client_type') // ✅ Ajouté client_type
                ->get();

            if ($clients->isEmpty()) {
                return ['vip' => [], 'loyal' => [], 'potential' => []];
            }

            // Le reste reste identique...
            $avgValue = $clients->avg('value');
            $avgFrequency = $clients->avg('frequency');

            $vip = $clients->filter(function($client) use ($avgValue, $avgFrequency) {
                return $client->value > $avgValue && $client->frequency > $avgFrequency;
            })->sortByDesc('value')->take(5);

            $loyal = $clients->filter(function($client) use ($avgValue, $avgFrequency) {
                return $client->value <= $avgValue && $client->frequency > $avgFrequency;
            })->sortByDesc('frequency')->take(5);

            $potential = $clients->filter(function($client) use ($avgValue, $avgFrequency) {
                return $client->value > $avgValue && $client->frequency <= $avgFrequency;
            })->sortByDesc('value')->take(5);

            return [
                'vip' => $vip->map(function($client) {
                    return [
                        'name' => $client->name,
                        'value' => $client->value,
                        'frequency' => $client->frequency
                    ];
                })->values()->toArray(),
                'loyal' => $loyal->map(function($client) {
                    return [
                        'name' => $client->name,
                        'value' => $client->value,
                        'frequency' => $client->frequency
                    ];
                })->values()->toArray(),
                'potential' => $potential->map(function($client) {
                    return [
                        'name' => $client->name,
                        'value' => $client->value,
                        'last_contact' => Carbon::parse($client->last_contact)->diffForHumans()
                    ];
                })->values()->toArray()
            ];
        }
    /************************** FIN BLOC DES STATS DES CLIENTS ******************/
















    /*************************** LES METHODES UTILITAIRES *********************************/
    /**
     * Détermine la période selon les filtres avec validation.
     */
    private function getQuotesReportPeriod(array $filters): array
    {
        // Si période personnalisée avec dates spécifiées
        if (($filters['period'] ?? null) === 'custom' && 
            isset($filters['start_date'], $filters['end_date'])) {
            return [
                Carbon::parse($filters['start_date'])->startOfDay(),
                Carbon::parse($filters['end_date'])->endOfDay()
            ];
        }

        // Période prédéfinie (par défaut 30 jours)
        $days = match($filters['period'] ?? '30') {
            '7' => 7,
            '90' => 90,
            '365' => 365,
            default => 30
        };

        return [
            now()->subDays($days)->startOfDay(),
            now()->endOfDay()
        ];
    }

    /**
     * Calcule le résumé des devis de manière optimisée.
     */
    private function calculateQuotesSummary($quotes, Carbon $startDate, Carbon $endDate): array
    {
        // Calculs directs sur la collection en mémoire (plus rapide que des requêtes multiples)
        $totalQuotes = $quotes->count();
        $totalValue = $quotes->sum('total_ttc');
        $averageValue = $totalQuotes > 0 ? $totalValue / $totalQuotes : 0;

        // Filtrage des devis acceptés
        $acceptedQuotes = $quotes->where('status', 'accepte');
        $acceptedCount = $acceptedQuotes->count();
        $acceptedValue = $acceptedQuotes->sum('total_ttc');

        // Devis en attente (définitifs et envoyés)
        $pendingQuotes = $quotes->whereIn('status', ['definitif', 'envoye']);
        $pendingValue = $pendingQuotes->sum('total_ttc');

        // Taux de conversion
        $conversionRate = $totalQuotes > 0 ? ($acceptedCount / $totalQuotes) * 100 : 0;

        return [
            'total_quotes' => $totalQuotes,
            'total_value' => $totalValue,
            'average_value' => $averageValue,
            'accepted_quotes' => $acceptedCount,
            'accepted_value' => $acceptedValue,
            'conversion_rate' => $conversionRate,
            'pending_value' => $pendingValue
        ];
    }

    /**
     * Évolution temporelle avec requête SQL optimisée.
     */
    private function getQuotesEvolutionOptimized(Carbon $startDate, Carbon $endDate, array $filters): array
    {
        // Détermination du format de groupement selon la période
        $daysDiff = $startDate->diffInDays($endDate);
        $format = match(true) {
            $daysDiff <= 7 => '%Y-%m-%d',      // Par jour si <= 7 jours
            $daysDiff <= 30 => '%Y-%m-%d',     // Par jour si <= 30 jours  
            $daysDiff <= 90 => '%Y-%u',        // Par semaine si <= 90 jours
            default => '%Y-%m'                 // Par mois pour > 90 jours
        };

        // Requête SQL optimisée avec groupement direct
        $query = Quote::whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw("
                DATE_FORMAT(created_at, '{$format}') as period,
                COUNT(*) as total_quotes,
                COUNT(CASE WHEN status = 'accepte' THEN 1 END) as accepted_quotes,
                SUM(total_ttc) as total_value,
                SUM(CASE WHEN status = 'accepte' THEN total_ttc ELSE 0 END) as accepted_value
            ");

        // Application des filtres
       // Application des filtres
        if (!empty($filters['status'])) {
            $query->whereIn('status', $filters['status']);
        }
        if (!empty($filters['client_id'])) {
            $query->where('client_id', $filters['client_id']);
        }
        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']); // ← CORRIGÉ
        }

        return $query->groupBy('period')
            ->orderBy('period')
            ->get()
            ->map(function ($item) {
                return [
                    'period' => $item->period,
                    'total_quotes' => $item->total_quotes,
                    'accepted_quotes' => $item->accepted_quotes,
                    'total_value' => $item->total_value,
                    'accepted_value' => $item->accepted_value
                ];
            })
            ->toArray();
    }

    /**
     * Top clients optimisé avec agrégation directe.
     */
    // private function getTopClientsOptimized($quotes): array
    // {
    //     return $quotes->groupBy('client_id')
    //         ->map(function ($clientQuotes) {
    //             $client = $clientQuotes->first()->client;
    //             return [
    //                 'client_id' => $client->id,
    //                 'company_name' => $client->client_type === 'particulier' ? 
    //                     strtoupper($client->name) : 
    //                     strtoupper($client->company_name),
    //                 'client_type' => $client->client_type,
    //                 'quotes_count' => $clientQuotes->count(),
    //                 'total_value' => $clientQuotes->sum('total_ttc'),
    //                 'accepted_count' => $clientQuotes->where('status', 'definitif')->count(),
    //                 'accepted_value' => $clientQuotes->where('status', 'definitif')->sum('total_ttc')
    //             ];
    //         })
    //         ->sortByDesc('total_value')
    //         ->take(15) // Top 15 pour avoir de la marge
    //         ->values()
    //         ->toArray();
    // }

    private function getTopClientsOptimized($quotes): array 
    {
        return $quotes->groupBy('client_id')
            ->map(function ($clientQuotes) {
                $client = $clientQuotes->first()->client;
                return [
                    'client_id' => $client->id,
                    'company_name' => $client->client_type === 'particulier' ?
                        strtoupper($client->name) :
                        strtoupper($client->company_name),
                    'client_code' => $client->client_code ?? 'N/A', // ✅ Ajouté
                    'client_type' => $client->client_type,
                    'quotes_count' => $clientQuotes->count(),
                    'total_value' => $clientQuotes->sum('total_ttc'),
                    'accepted_count' => $clientQuotes->where('status', 'definitif')->count(),
                    'accepted_value' => $clientQuotes->where('status', 'definitif')->sum('total_ttc')
                ];
            })
            ->sortByDesc('total_value')
            ->take(15)
            ->values()
            ->toArray();
    }

    /**
     * Performance utilisateurs optimisée.
     */
   /**
     * Performance utilisateurs optimisée avec gestion des utilisateurs manquants.
     */
    private function getUserPerformanceOptimized($quotes): array
    {
        return $quotes->groupBy('created_by')
            ->map(function ($userQuotes, $userId) {
                // === VÉRIFICATION DE L'EXISTENCE DE L'UTILISATEUR ===
                $firstQuote = $userQuotes->first();
                
                // Si pas de devis ou pas d'utilisateur associé, on ignore
                if (!$firstQuote || !$firstQuote->user) {
                    return null; // Sera filtré plus tard
                }
                
                $user = $firstQuote->user;
                $acceptedQuotes = $userQuotes->where('status', 'accepte');
                
                return [
                    'user_id' => $user->id,
                    'name' => $user->name,
                    'quotes_count' => $userQuotes->count(),
                    'accepted_count' => $acceptedQuotes->count(),
                    'total_value' => $userQuotes->sum('total_ttc'),
                    'accepted_value' => $acceptedQuotes->sum('total_ttc'),
                    'conversion_rate' => $userQuotes->count() > 0 ? 
                        ($acceptedQuotes->count() / $userQuotes->count()) * 100 : 0
                ];
            })
            ->filter() // === SUPPRIME LES VALEURS NULL ===
            ->sortByDesc('total_value')
            ->values()
            ->toArray();
    }
    /**
     * Entonnoir de conversion avec requête unique optimisée.
     */
    private function getConversionFunnelOptimized(Carbon $startDate, Carbon $endDate): array
    {
        // Requête unique pour tous les statuts avec comptage
        $statusCounts = Quote::whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('
                COUNT(*) as total,
                COUNT(CASE WHEN status = "provisoire" THEN 1 END) as provisoire,
                COUNT(CASE WHEN status = "definitif" THEN 1 END) as definitif,
                COUNT(CASE WHEN status = "envoye" THEN 1 END) as envoye,
                COUNT(CASE WHEN status = "accepte" THEN 1 END) as accepte
            ')
            ->first();

        $total = $statusCounts->total;
        $provisoire = $statusCounts->provisoire;
        $definitif = $statusCounts->definitif;
        $envoye = $statusCounts->envoye;
        $accepte = $statusCounts->accepte;

        // Construction des étapes avec taux de rétention
        $stages = [
            ['name' => 'Créés', 'count' => $total, 'rate' => 100],
            ['name' => 'Provisoires', 'count' => $provisoire, 'rate' => $total > 0 ? ($provisoire / $total) * 100 : 0],
            ['name' => 'Définitifs', 'count' => $definitif, 'rate' => $total > 0 ? ($definitif / $total) * 100 : 0],
            ['name' => 'Envoyés', 'count' => $envoye, 'rate' => $total > 0 ? ($envoye / $total) * 100 : 0],
            ['name' => 'Acceptés', 'count' => $accepte, 'rate' => $total > 0 ? ($accepte / $total) * 100 : 0]
        ];

        // Calcul des taux de conversion entre étapes
        $conversionRates = [
            'overall' => $total > 0 ? ($accepte / $total) * 100 : 0,
            'provisoire_to_definitif' => $provisoire > 0 ? ($definitif / $provisoire) * 100 : 0,
            'definitif_to_envoye' => $definitif > 0 ? ($envoye / $definitif) * 100 : 0,
            'envoye_to_accepte' => $envoye > 0 ? ($accepte / $envoye) * 100 : 0
        ];

        return [
            'stages' => $stages,
            'conversion_rates' => $conversionRates
        ];
    }

    /**
     * Retourne le label lisible d'un statut.
     */
    private function getStatusLabel(string $status): string
    {
        return match($status) {
            'provisoire' => 'Provisoire',
            'en_attente_dxf' => 'En attente DXF',
            'en_attente_temps' => 'En attente temps',
            'definitif' => 'Définitif',
            'envoye' => 'Envoyé',
            'accepte' => 'Accepté',
            'refuse' => 'Refusé',
            'expire' => 'Expiré',
            default => ucfirst($status)
        };
    }
}