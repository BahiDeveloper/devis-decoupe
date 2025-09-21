<?php

namespace App\Http\Controllers;

use App\Models\Quote;
use App\Models\Client;
use App\Models\Material;
use App\Models\QuoteHistory;
use App\Models\DxfFile;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
  
    public function index(Request $request): View
    {
        // Période par défaut: 30 derniers jours
        $period = $request->input('period', '30');
        $startDate = $this->getStartDate($period);
        $endDate = now();

        // KPIs principaux
        $kpis = $this->getMainKPIs($startDate, $endDate);
        
        // Graphiques pour le dashboard
        $charts = [
            'quotes_evolution' => $this->getQuotesEvolution($startDate, $endDate),
            'status_distribution' => $this->getStatusDistribution($startDate, $endDate),
            'revenue_evolution' => $this->getRevenueEvolution($startDate, $endDate),
            'materials_usage' => $this->getMaterialsUsage($startDate, $endDate),
            'client_types_stats' => $this->getClientTypesStats($startDate, $endDate), // NOUVEAU
            'top_client_types' => $this->getTopClientTypes($startDate, $endDate), // NOUVEAU
            'top_clients' => $this->getTopClients($startDate, $endDate) // NOUVEAU
        ];

        // Activité récente
        $recentActivity = QuoteHistory::with(['quote', 'user'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        // Devis nécessitant attention
        $alertQuotes = $this->getQuotesNeedingAttention();

        // Statistiques rapides par utilisateur
        $userStats = $this->getUserStats($startDate, $endDate);
        // dd($kpis);
        return view('dashboard.index', compact(
            'kpis', 'charts', 'recentActivity', 'alertQuotes', 'userStats', 'period'
        ));
    }

    /**
     * Display analytics page.
     */
    public function analytics(Request $request): View
    {
        // Période configurable
        $startDate = $request->input('start_date') ? 
            Carbon::parse($request->input('start_date')) : 
            now()->subDays(90);
        
        $endDate = $request->input('end_date') ? 
            Carbon::parse($request->input('end_date')) : 
            now();

        // Analytics avancés
        $analytics = [
            'performance_metrics' => $this->getPerformanceMetrics($startDate, $endDate),
            'conversion_funnel' => $this->getConversionFunnel($startDate, $endDate),
            'client_analysis' => $this->getClientAnalysis($startDate, $endDate),
            'material_profitability' => $this->getMaterialProfitability($startDate, $endDate),
            'laser_time_analysis' => $this->getLaserTimeAnalysis($startDate, $endDate),
            'pricing_trends' => $this->getPricingTrends($startDate, $endDate)
        ];

        return view('dashboard.analytics', compact('analytics', 'startDate', 'endDate'));
    }

    /**
     * Get main KPIs for dashboard.
     */
    public function getStats(Request $request): JsonResponse
    {
        $period = $request->input('period', '30');
        $startDate = $this->getStartDate($period);
        $endDate = now();

        $kpis = $this->getMainKPIs($startDate, $endDate);

        return response()->json($kpis);
    }

    // private function getMainKPIs(Carbon $startDate, Carbon $endDate): array
    // {
    //     $previousPeriod = $startDate->diffInDays($endDate);
    //     $previousStart = $startDate->copy()->subDays($previousPeriod);
    //     $previousEnd = $startDate->copy();

    //     // KPIs période courante
    //     $currentQuotes = Quote::betweenDates($startDate, $endDate);
    //     $currentRevenue = Quote::betweenDates($startDate, $endDate)
    //         ->where('status', 'accepte')
    //         ->sum('total_ttc');
        
    //     // KPIs période précédente pour comparaison
    //     $previousQuotes = Quote::betweenDates($previousStart, $previousEnd);
    //     $previousRevenue = Quote::betweenDates($previousStart, $previousEnd)
    //         ->where('status', 'accepte')
    //         ->sum('total_ttc');

    //     // Nouveaux KPIs pour devis provisoires et définitifs
    //     $provisoireQuotes = Quote::betweenDates($startDate, $endDate)->byStatus('provisoire');
    //     $definitifQuotes = Quote::betweenDates($startDate, $endDate)->byStatus('definitif');
        
    //     $totalAllQuotes = Quote::betweenDates($startDate, $endDate)->sum('total_ttc');

    //     return [
    //         'quotes' => [
    //             'total' => $currentQuotes->count(),
    //             'previous' => $previousQuotes->count(),
    //             'change' => $this->calculatePercentageChange(
    //                 $currentQuotes->count(), 
    //                 $previousQuotes->count()
    //             ),
    //             'total_amount' => $totalAllQuotes,
    //             'total_amount_formatted' => number_format($totalAllQuotes, 0, ',', ' ') . ' FCFA'
    //         ],
    //         'revenue' => [
    //             'total' => $currentRevenue,
    //             'previous' => $previousRevenue,
    //             'change' => $this->calculatePercentageChange($currentRevenue, $previousRevenue),
    //             'formatted' => number_format($currentRevenue, 0, ',', ' ') . ' FCFA'
    //         ],
    //         'conversion_rate' => [
    //             'rate' => $this->getConversionRate($startDate, $endDate),
    //             'previous' => $this->getConversionRate($previousStart, $previousEnd)
    //         ],
    //         'average_quote_value' => [
    //             'value' => $currentQuotes->avg('total_ttc') ?? 0,
    //             'previous' => $previousQuotes->avg('total_ttc') ?? 0,
    //             'formatted' => number_format($currentQuotes->avg('total_ttc') ?? 0, 0, ',', ' ') . ' FCFA'
    //         ],
    //         'active_clients' => [
    //             'count' => $currentQuotes->distinct('client_id')->count(),
    //             'previous' => $previousQuotes->distinct('client_id')->count()
    //         ],
    //         'pending_quotes' => Quote::whereIn('status', ['provisoire', 'en_attente_dxf', 'en_attente_temps', 'definitif'])->count(),
    //         // Nouveaux KPIs
    //         'provisoire_quotes' => [
    //             'count' => $provisoireQuotes->count(),
    //             'total_amount' => $provisoireQuotes->sum('total_ttc'),
    //             'formatted' => number_format($provisoireQuotes->sum('total_ttc'), 0, ',', ' ') . ' FCFA'
    //         ],
    //         'definitif_quotes' => [
    //             'count' => $definitifQuotes->count(),
    //             'total_amount' => $definitifQuotes->sum('total_ttc'),
    //             'formatted' => number_format($definitifQuotes->sum('total_ttc'), 0, ',', ' ') . ' FCFA'
    //         ]
    //     ];
    // }
    private function getMainKPIs(Carbon $startDate, Carbon $endDate): array
    {
        $previousPeriod = $startDate->diffInDays($endDate);
        $previousStart = $startDate->copy()->subDays($previousPeriod);
        $previousEnd = $startDate->copy();

        // KPIs période courante
        $currentQuotes = Quote::betweenDates($startDate, $endDate);
        $currentRevenue = Quote::betweenDates($startDate, $endDate)
            ->where('status', 'accepte')
            ->sum('total_ttc');
        
        // KPIs période précédente pour comparaison
        $previousQuotes = Quote::betweenDates($previousStart, $previousEnd);
        $previousRevenue = Quote::betweenDates($previousStart, $previousEnd)
            ->where('status', 'accepte')
            ->sum('total_ttc');

        // Nouveaux KPIs
        $provisoireQuotes = Quote::betweenDates($startDate, $endDate)->byStatus('provisoire');
        $definitifQuotes = Quote::betweenDates($startDate, $endDate)->byStatus('definitif');
        $enCoursQuotes = Quote::betweenDates($startDate, $endDate)->byStatus('en_cours'); // NOUVEAU
        
        $totalAllQuotes = Quote::betweenDates($startDate, $endDate)->sum('total_ttc');

        return [
            'quotes' => [
                'total' => $currentQuotes->count(),
                'previous' => $previousQuotes->count(),
                'change' => $this->calculatePercentageChange(
                    $currentQuotes->count(), 
                    $previousQuotes->count()
                ),
                'total_amount' => $totalAllQuotes,
                'total_amount_formatted' => number_format($totalAllQuotes, 0, ',', ' ') . ' FCFA'
            ],
            'revenue' => [
                'total' => $currentRevenue,
                'previous' => $previousRevenue,
                'change' => $this->calculatePercentageChange($currentRevenue, $previousRevenue),
                'formatted' => number_format($currentRevenue, 0, ',', ' ') . ' FCFA'
            ],
            'conversion_rate' => [
                'rate' => $this->getConversionRate($startDate, $endDate),
                'previous' => $this->getConversionRate($previousStart, $previousEnd)
            ],
            'active_clients' => [
                'count' => $currentQuotes->distinct('client_id')->count(),
                'previous' => $previousQuotes->distinct('client_id')->count()
            ],
            'pending_quotes' => Quote::whereIn('status', ['provisoire', 'en_attente_dxf', 'en_attente_temps', 'definitif'])->count(),
            'provisoire_quotes' => [
                'count' => $provisoireQuotes->count(),
                'total_amount' => $provisoireQuotes->sum('total_ttc'),
                'formatted' => number_format($provisoireQuotes->sum('total_ttc'), 0, ',', ' ') . ' FCFA'
            ],
            'definitif_quotes' => [
                'count' => $definitifQuotes->count(),
                'total_amount' => $definitifQuotes->sum('total_ttc'),
                'formatted' => number_format($definitifQuotes->sum('total_ttc'), 0, ',', ' ') . ' FCFA'
            ],
            // NOUVEAU : Remplace average_quote_value
            'en_cours_quotes' => [
                'count' => $enCoursQuotes->count(),
                'total_amount' => $enCoursQuotes->sum('total_ttc'),
                'formatted' => number_format($enCoursQuotes->sum('total_ttc'), 0, ',', ' ') . ' FCFA'
            ]
        ];
    }


    /**
     * Get quotes evolution over time.
     */
    private function getQuotesEvolution(Carbon $startDate, Carbon $endDate): array
    {
        $daysDiff = $startDate->diffInDays($endDate);
        
        // Adapter le groupement selon la période
        if ($daysDiff <= 7) {
            // 7 jours ou moins : affichage par jour
            return $this->getQuotesEvolutionByDay($startDate, $endDate);
        } elseif ($daysDiff <= 30) {
            // 8-30 jours : affichage par jour mais échantillonné
            return $this->getQuotesEvolutionByDay($startDate, $endDate, 1);
        } elseif ($daysDiff <= 90) {
            // 31-90 jours : groupement par semaine
            return $this->getQuotesEvolutionByWeek($startDate, $endDate);
        } else {
            // Plus de 90 jours : groupement par mois
            return $this->getQuotesEvolutionByMonth($startDate, $endDate);
        }
    }

    private function getQuotesEvolutionByDay(Carbon $startDate, Carbon $endDate, int $step = 1): array
    {
        $quotes = Quote::betweenDates($startDate, $endDate)
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count, status')
            ->groupBy('date', 'status')
            ->orderBy('date')
            ->get();

        $evolution = [];
        $current = $startDate->copy();
        $dayCount = 0;

        while ($current <= $endDate) {
            if ($dayCount % $step === 0) {
                $dateStr = $current->format('Y-m-d');
                $dayQuotes = $quotes->where('date', $dateStr);
                
                $evolution[] = [
                    'date' => $current->format('d/m'),
                    'total' => $dayQuotes->sum('count'),
                    'provisoire' => $dayQuotes->where('status', 'provisoire')->sum('count'),
                    'definitif' => $dayQuotes->where('status', 'definitif')->sum('count'),
                    'accepte' => $dayQuotes->where('status', 'accepte')->sum('count')
                ];
            }
            
            $current->addDay();
            $dayCount++;
        }

        return $evolution;
    }

    private function getQuotesEvolutionByWeek(Carbon $startDate, Carbon $endDate): array
    {
        $quotes = Quote::betweenDates($startDate, $endDate)
            ->selectRaw('YEARWEEK(created_at) as week, COUNT(*) as count, status')
            ->groupBy('week', 'status')
            ->orderBy('week')
            ->get();

        $evolution = [];
        $current = $startDate->copy()->startOfWeek();

        while ($current <= $endDate) {
            $weekStr = $current->format('oW'); // Year + week number
            $weekQuotes = $quotes->where('week', $weekStr);
            
            $evolution[] = [
                'date' => 'S' . $current->weekOfYear,
                'total' => $weekQuotes->sum('count'),
                'provisoire' => $weekQuotes->where('status', 'provisoire')->sum('count'),
                'definitif' => $weekQuotes->where('status', 'definitif')->sum('count'),
                'accepte' => $weekQuotes->where('status', 'accepte')->sum('count')
            ];
            
            $current->addWeek();
        }

        return $evolution;
    }

    private function getQuotesEvolutionByMonth(Carbon $startDate, Carbon $endDate): array
    {
        $quotes = Quote::betweenDates($startDate, $endDate)
            ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month, COUNT(*) as count, status')
            ->groupBy('month', 'status')
            ->orderBy('month')
            ->get();

        $evolution = [];
        $current = $startDate->copy()->startOfMonth();

        while ($current <= $endDate) {
            $monthStr = $current->format('Y-m');
            $monthQuotes = $quotes->where('month', $monthStr);
            
            $evolution[] = [
                'date' => $current->format('M'),
                'total' => $monthQuotes->sum('count'),
                'provisoire' => $monthQuotes->where('status', 'provisoire')->sum('count'),
                'definitif' => $monthQuotes->where('status', 'definitif')->sum('count'),
                'accepte' => $monthQuotes->where('status', 'accepte')->sum('count')
            ];
            
            $current->addMonth();
        }

        return $evolution;
    }

    /**
     * Get status distribution.
     */
    private function getStatusDistribution(Carbon $startDate, Carbon $endDate): array
    {
        return Quote::betweenDates($startDate, $endDate)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get()
            ->map(function ($item) {
                return [
                    'status' => $item->status,
                    'label' => (new Quote(['status' => $item->status]))->status_label,
                    'count' => $item->count
                ];
            })
            ->toArray();
    }

    /**
     * Get revenue evolution.
     */
    private function getRevenueEvolution(Carbon $startDate, Carbon $endDate): array
    {
        $revenue = Quote::betweenDates($startDate, $endDate)
            ->where('status', 'accepte')
            ->selectRaw('DATE(accepted_at) as date, SUM(total_ttc) as revenue')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $evolution = [];
        $current = $startDate->copy();
        $cumulative = 0;

        while ($current <= $endDate) {
            $dateStr = $current->format('Y-m-d');
            $dayRevenue = $revenue->where('date', $dateStr)->first();
            $dailyAmount = $dayRevenue ? $dayRevenue->revenue : 0;
            $cumulative += $dailyAmount;
            
            $evolution[] = [
                'date' => $current->format('d/m'),
                'daily' => $dailyAmount,
                'cumulative' => $cumulative
            ];
            
            $current->addDay();
        }

        return $evolution;
    }

    /**
     * Get materials usage statistics with thickness and revenue.
     */
    // private function getMaterialsUsage(Carbon $startDate, Carbon $endDate): array
    // {
    //     return DB::table('quote_lines')
    //         ->join('quotes', 'quote_lines.quote_id', '=', 'quotes.id')
    //         ->join('materials', 'quote_lines.material_id', '=', 'materials.id')
    //         ->whereBetween('quotes.created_at', [$startDate, $endDate])
    //         ->selectRaw('
    //             materials.name as material_name,
    //             quote_lines.thickness_mm,
    //             CONCAT(materials.name, " - ", quote_lines.thickness_mm, "mm") as full_name,
    //             COUNT(quote_lines.id) as usage_count,
    //             SUM(quote_lines.quantity) as total_quantity,
    //             SUM(quote_lines.line_total) as total_revenue,
    //             AVG(quote_lines.line_total) as avg_line_value,
    //             SUM(CASE WHEN quotes.status = "definitif" THEN quote_lines.line_total ELSE 0 END) as confirmed_revenue,
    //             SUM(quote_lines.sheet_subtotal) as total_sheet_revenue,
    //             SUM(quote_lines.cutting_subtotal) as total_cutting_revenue,
    //             SUM(quote_lines.laser_subtotal) as total_laser_revenue
    //         ')
    //         ->groupBy('materials.id', 'quote_lines.thickness_mm', 'materials.name')
    //         // ->orderBy('total_revenue', 'desc')
    //         ->orderBy('total_quantity', 'desc') 
    //         ->limit(10)
    //         ->get()
    //         ->toArray();
    // }

    private function getMaterialsUsage(Carbon $startDate, Carbon $endDate): array
    {
        return DB::table('quote_lines')
            ->join('quotes', 'quote_lines.quote_id', '=', 'quotes.id')
            ->join('materials', 'quote_lines.material_id', '=', 'materials.id')
            ->join('sheet_prices', function($join) {
                $join->on('quote_lines.material_id', '=', 'sheet_prices.material_id')
                    ->on('quote_lines.thickness_mm', '=', 'sheet_prices.thickness_mm');
            })
            ->join('sheet_sizes', 'sheet_prices.size_id', '=', 'sheet_sizes.id')
            ->whereBetween('quotes.created_at', [$startDate, $endDate])
            ->selectRaw('
                materials.name as material_name,
                quote_lines.thickness_mm,
                sheet_sizes.designation as size_designation,
                CONCAT(materials.name, " - ", quote_lines.thickness_mm, "mm - ", sheet_sizes.designation) as full_name,
                COUNT(quote_lines.id) as usage_count,
                SUM(quote_lines.quantity) as total_quantity,
                SUM(quote_lines.line_total) as total_revenue,
                AVG(quote_lines.line_total) as avg_line_value,
                SUM(CASE WHEN quotes.status = "definitif" THEN quote_lines.line_total ELSE 0 END) as confirmed_revenue,
                SUM(quote_lines.sheet_subtotal) as total_sheet_revenue,
                SUM(quote_lines.cutting_subtotal) as total_cutting_revenue,
                SUM(quote_lines.laser_subtotal) as total_laser_revenue
            ')
            ->groupBy('materials.id', 'quote_lines.thickness_mm', 'sheet_sizes.id', 'materials.name', 'sheet_sizes.designation')
            ->orderBy('total_quantity', 'desc') 
            ->limit(10)
            ->get()
            ->toArray();
    }


    /**
     * Get performance metrics.
     */
    private function getPerformanceMetrics(Carbon $startDate, Carbon $endDate): array
    {
        // Version simple avec des requêtes séparées
        $totalQuotes = Quote::betweenDates($startDate, $endDate)->count();
        $totalLines = DB::table('quote_lines')
            ->join('quotes', 'quote_lines.quote_id', '=', 'quotes.id')
            ->whereBetween('quotes.created_at', [$startDate, $endDate])
            ->count();
        
        $averageLines = $totalQuotes > 0 ? $totalLines / $totalQuotes : 0;
        
        return [
            'quote_creation_time' => [
                'average_lines' => round($averageLines, 2),
                'average_processing_time' => $this->getAverageProcessingTime($startDate, $endDate)
            ],
            'laser_time_accuracy' => $this->getLaserTimeAccuracy($startDate, $endDate),
            'client_satisfaction' => [
                'acceptance_rate' => $this->getConversionRate($startDate, $endDate),
                'average_response_time' => $this->getAverageResponseTime($startDate, $endDate)
            ]
        ];
    }

    /**
     * Get conversion funnel data.
     */
    private function getConversionFunnel(Carbon $startDate, Carbon $endDate): array
    {
        $total = Quote::betweenDates($startDate, $endDate)->count();
        $provisoire = Quote::betweenDates($startDate, $endDate)->byStatus('provisoire')->count();
        $definitif = Quote::betweenDates($startDate, $endDate)->definitive()->count();
        $envoye = Quote::betweenDates($startDate, $endDate)->byStatus('envoye')->count();
        $accepte = Quote::betweenDates($startDate, $endDate)->byStatus('accepte')->count();

        return [
            'total_created' => $total,
            'provisional' => $provisoire,
            'definitive' => $definitif,
            'sent' => $envoye,
            'accepted' => $accepte,
            'conversion_rates' => [
                'provisional_to_definitive' => $provisoire > 0 ? ($definitif / $provisoire) * 100 : 0,
                'definitive_to_sent' => $definitif > 0 ? ($envoye / $definitif) * 100 : 0,
                'sent_to_accepted' => $envoye > 0 ? ($accepte / $envoye) * 100 : 0,
                'overall' => $total > 0 ? ($accepte / $total) * 100 : 0
            ]
        ];
    }

    /**
     * Get client analysis.
     */
    private function getClientAnalysis(Carbon $startDate, Carbon $endDate): array
    {
        $topClients = DB::table('quotes')
            ->join('clients', 'quotes.client_id', '=', 'clients.id')
            ->whereBetween('quotes.created_at', [$startDate, $endDate])
            ->where('quotes.status', 'accepte')
            ->selectRaw('clients.company_name, COUNT(*) as quote_count, SUM(quotes.total_ttc) as total_revenue')
            ->groupBy('clients.id', 'clients.company_name')
            ->orderBy('total_revenue', 'desc')
            ->limit(10)
            ->get();

        $newClients = Client::whereBetween('created_at', [$startDate, $endDate])->count();
        $activeClients = Quote::betweenDates($startDate, $endDate)
            ->distinct('client_id')
            ->count();

        return [
            'top_clients' => $topClients,
            'new_clients' => $newClients,
            'active_clients' => $activeClients,
            'client_retention' => $this->getClientRetention($startDate, $endDate)
        ];
    }

    /**
     * Get quotes needing attention.
     */
    // private function getQuotesNeedingAttention(): array
    // {
    //     return [
    //         'expired' => Quote::where('valid_until', '<', now())
    //             ->whereIn('status', ['provisoire', 'definitif', 'envoye'])
    //             ->with('client')
    //             ->limit(5)
    //             ->get(),
    //         'pending_dxf' => Quote::byStatus('en_attente_dxf')
    //             ->where('created_at', '<', now()->subDays(2))
    //             ->with('client')
    //             ->limit(5)
    //             ->get(),
    //         'long_processing' => Quote::byStatus('en_attente_temps')
    //             ->where('updated_at', '<', now()->subHours(24))
    //             ->with('client')
    //             ->limit(5)
    //             ->get()
    //     ];
    // }*

    private function getQuotesNeedingAttention(): array
    {
        return [
            'high_value_quotes' => Quote::whereIn('status', ['provisoire', 'en_cours'])
                ->where('total_ttc', '>=', 1000000)
                ->with(['client'])
                ->orderBy('total_ttc', 'desc')
                ->limit(10)
                ->get()
        ];
    }

    /**
     * Helper methods.
     */
    private function getStartDate(string $period): Carbon
    {
        return match($period) {
            '7' => now()->subDays(7),
            '30' => now()->subDays(30),
            '90' => now()->subDays(90),
            '365' => now()->subDays(365),
            default => now()->subDays(30)
        };
    }

    private function calculatePercentageChange($current, $previous): float
    {
        if ($previous == 0) return $current > 0 ? 100 : 0;
        return (($current - $previous) / $previous) * 100;
    }

    private function getConversionRate(Carbon $startDate, Carbon $endDate): float
    {
        $total = Quote::betweenDates($startDate, $endDate)->count();
        $accepted = Quote::betweenDates($startDate, $endDate)->byStatus('accepte')->count();
        
        return $total > 0 ? ($accepted / $total) * 100 : 0;
    }

    private function getUserStats(Carbon $startDate, Carbon $endDate): array
    {
        return DB::table('quotes')
            ->join('users', 'quotes.user_id', '=', 'users.id')
            ->whereBetween('quotes.created_at', [$startDate, $endDate])
            ->selectRaw('users.name, COUNT(*) as quote_count, SUM(CASE WHEN quotes.status = "accepte" THEN quotes.total_ttc ELSE 0 END) as revenue')
            ->groupBy('users.id', 'users.name')
            ->orderBy('quote_count', 'desc')
            ->get()
            ->toArray();
    }

    private function getAverageProcessingTime(Carbon $startDate, Carbon $endDate): float
    {
        return Quote::betweenDates($startDate, $endDate)
            ->whereNotNull('completed_at')
            ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, created_at, completed_at)) as avg_hours')
            ->value('avg_hours') ?? 0;
    }

    private function getLaserTimeAccuracy(Carbon $startDate, Carbon $endDate): array
    {
        // Analyse de la précision des temps laser estimés vs réels
        $dxfFiles = DxfFile::whereBetween('uploaded_at', [$startDate, $endDate])
            ->whereNotNull('laser_time_seconds')
            ->where('status', 'processed')
            ->get();

        $totalFiles = $dxfFiles->count();
        $averageProcessingTime = $dxfFiles->avg('processing_duration_seconds') ?? 0;

        return [
            'total_analyzed' => $totalFiles,
            'average_processing_time' => $averageProcessingTime,
            'success_rate' => $totalFiles > 0 ? 
                ($dxfFiles->where('status', 'processed')->count() / $totalFiles) * 100 : 0
        ];
    }

    private function getAverageResponseTime(Carbon $startDate, Carbon $endDate): float
    {
        return Quote::betweenDates($startDate, $endDate)
            ->whereNotNull('sent_at')
            ->whereNotNull('accepted_at')
            ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, sent_at, accepted_at)) as avg_hours')
            ->value('avg_hours') ?? 0;
    }

    private function getMaterialProfitability(Carbon $startDate, Carbon $endDate): array
    {
        return DB::table('quote_lines')
            ->join('quotes', 'quote_lines.quote_id', '=', 'quotes.id')
            ->join('materials', 'quote_lines.material_id', '=', 'materials.id')
            ->whereBetween('quotes.created_at', [$startDate, $endDate])
            ->where('quotes.status', 'accepte')
            ->selectRaw('
                materials.name,
                COUNT(*) as usage_count,
                SUM(quote_lines.line_total) as total_revenue,
                AVG(quote_lines.line_total) as avg_line_value
            ')
            ->groupBy('materials.id', 'materials.name')
            ->orderBy('total_revenue', 'desc')
            ->get()
            ->toArray();
    }

    private function getLaserTimeAnalysis(Carbon $startDate, Carbon $endDate): array
    {
        return [
            'total_laser_hours' => Quote::betweenDates($startDate, $endDate)
                ->whereNotNull('laser_time_seconds')
                ->sum('laser_time_seconds') / 3600,
            'average_per_quote' => Quote::betweenDates($startDate, $endDate)
                ->whereNotNull('laser_time_seconds')
                ->avg('laser_time_seconds') ?? 0,
            'laser_revenue' => Quote::betweenDates($startDate, $endDate)
                ->where('status', 'accepte')
                ->sum('subtotal_laser')
        ];
    }

    private function getPricingTrends(Carbon $startDate, Carbon $endDate): array
    {
        return [
            'average_quote_value_trend' => $this->getAverageQuoteValueTrend($startDate, $endDate),
            'discount_usage' => Quote::betweenDates($startDate, $endDate)
                ->where('discount_rate', '>', 0)
                ->count(),
            'average_discount' => Quote::betweenDates($startDate, $endDate)
                ->where('discount_rate', '>', 0)
                ->avg('discount_rate') ?? 0
        ];
    }

    private function getAverageQuoteValueTrend(Carbon $startDate, Carbon $endDate): array
    {
        $weeks = [];
        $current = $startDate->copy()->startOfWeek();
        
        while ($current <= $endDate) {
            $weekEnd = $current->copy()->endOfWeek();
            $avgValue = Quote::betweenDates($current, $weekEnd)
                ->avg('total_ttc') ?? 0;
                
            $weeks[] = [
                'week' => $current->format('d/m'),
                'average_value' => $avgValue
            ];
            
            $current->addWeek();
        }
        
        return $weeks;
    }

    private function getClientRetention(Carbon $startDate, Carbon $endDate): float
    {
        $previousPeriod = $startDate->diffInDays($endDate);
        $previousStart = $startDate->copy()->subDays($previousPeriod);
        
        $previousClients = Quote::betweenDates($previousStart, $startDate)
            ->distinct('client_id')
            ->pluck('client_id');
            
        $currentClients = Quote::betweenDates($startDate, $endDate)
            ->distinct('client_id')
            ->pluck('client_id');
            
        $retainedClients = $previousClients->intersect($currentClients)->count();
        
        return $previousClients->count() > 0 ? 
            ($retainedClients / $previousClients->count()) * 100 : 0;
    }




    // ================================================
    // STATISTQIUES CLIENT 
    // ================================================
    private function getClientTypesStats(Carbon $startDate, Carbon $endDate): array
    {
        $clientStats = DB::table('quotes')
            ->join('clients', 'quotes.client_id', '=', 'clients.id')
            ->whereBetween('quotes.created_at', [$startDate, $endDate])
            ->selectRaw('
                COALESCE(clients.client_type, "Non défini") as client_type,
                COUNT(quotes.id) as quotes_count,
                COUNT(DISTINCT clients.id) as clients_count,
                SUM(CASE WHEN quotes.status = "accepte" THEN quotes.total_ttc ELSE 0 END) as revenue,
                AVG(quotes.total_ttc) as avg_quote_value
            ')
            ->groupBy('clients.client_type')
            ->orderBy('quotes_count', 'desc')
            ->get();

        // Si pas de colonne client_type, on peut utiliser une logique basée sur company_name
        if ($clientStats->isEmpty()) {
            $clientStats = $this->getClientTypesByCompanyPattern($startDate, $endDate);
        }

        $total = $clientStats->sum('quotes_count');
        
        return $clientStats->map(function ($item) use ($total) {
            return [
                'type' => $item->client_type ?: 'Non défini',
                'quotes_count' => $item->quotes_count,
                'clients_count' => $item->clients_count,
                'revenue' => $item->revenue,
                'avg_quote_value' => $item->avg_quote_value,
                'percentage' => $total > 0 ? round(($item->quotes_count / $total) * 100) : 0 // Supprimé la décimale
            ];
        })->toArray();
    }

    /**
     * Get top 10 clients by total quote amounts.
     */
    private function getTopClients(Carbon $startDate, Carbon $endDate): array
    {
    return DB::table('quotes')
        ->join('clients', 'quotes.client_id', '=', 'clients.id')
        ->whereBetween('quotes.created_at', [$startDate, $endDate])
        ->selectRaw('
            clients.id as client_id,
            clients.client_type,
            clients.name,
            clients.company_name,
            COUNT(*) as total_quotes,
            COUNT(CASE WHEN quotes.status = "provisoire" THEN 1 END) as provisoire_count,
            COUNT(CASE WHEN quotes.status = "definitif" THEN 1 END) as definitif_count,
            COUNT(CASE WHEN quotes.status = "accepte" THEN 1 END) as accepte_count,
            SUM(quotes.total_ttc) as total_amount,
            SUM(CASE WHEN quotes.status = "accepte" THEN quotes.total_ttc ELSE 0 END) as revenue_amount
        ')
        ->groupBy('clients.id', 'clients.client_type', 'clients.name', 'clients.company_name')
        ->orderBy('total_amount', 'desc')
        ->limit(10)
        ->get()
        ->map(function ($item) {
            // Nom d'affichage selon le type
            $displayName = $item->client_type === 'particulier' ? $item->name : $item->company_name;
            
            return [
                'client_id' => $item->client_id,
                'client_type' => $item->client_type,
                'display_name' => $displayName,
                'total_quotes' => $item->total_quotes,
                'provisoire_count' => $item->provisoire_count,
                'definitif_count' => $item->definitif_count,
                'accepte_count' => $item->accepte_count,
                'total_amount' => $item->total_amount,
                'revenue_amount' => $item->revenue_amount,
                'total_amount_formatted' => number_format($item->total_amount, 0, ',', ' ') . ' F',
                'revenue_amount_formatted' => number_format($item->revenue_amount, 0, ',', ' ') . ' F'
            ];
        })
        ->toArray();
}

    /**
     * Get top client types by quotes count.
     */
    private function getTopClientTypes(Carbon $startDate, Carbon $endDate): array
    {
        $topTypes = DB::table('quotes')
            ->join('clients', 'quotes.client_id', '=', 'clients.id')
            ->whereBetween('quotes.created_at', [$startDate, $endDate])
            ->selectRaw('
                COALESCE(clients.client_type, "Non défini") as client_type,
                COUNT(quotes.id) as quotes_count,
                SUM(CASE WHEN quotes.status = "accepte" THEN quotes.total_ttc ELSE 0 END) as revenue,
                COUNT(CASE WHEN quotes.status = "accepte" THEN 1 END) as accepted_quotes
            ')
            ->groupBy('clients.client_type')
            ->orderBy('quotes_count', 'desc')
            ->limit(8)
            ->get();

        // Fallback si pas de colonne client_type
        if ($topTypes->isEmpty()) {
            $topTypes = $this->getTopClientTypesByPattern($startDate, $endDate);
        }

        $maxQuotes = $topTypes->max('quotes_count');

        return $topTypes->map(function ($item) use ($maxQuotes) {
            return [
                'type' => $item->client_type ?: 'Non défini',
                'quotes_count' => $item->quotes_count,
                'revenue' => $item->revenue,
                'accepted_quotes' => $item->accepted_quotes,
                'conversion_rate' => $item->quotes_count > 0 ? 
                    round(($item->accepted_quotes / $item->quotes_count) * 100, 1) : 0,
                'percentage' => $maxQuotes > 0 ? ($item->quotes_count / $maxQuotes) * 100 : 0
            ];
        })->toArray();
    }

   /**
 * Fallback: Déterminer le type de client basé sur des patterns de noms.
 */
    /**
 * Fallback: Déterminer le type de client basé sur des patterns de noms.
 */
private function getClientTypesByCompanyPattern(Carbon $startDate, Carbon $endDate): \Illuminate\Support\Collection
{
    // Utiliser une sous-requête pour éviter le problème de GROUP BY
    $results = DB::select("
        SELECT 
            client_type,
            COUNT(*) as quotes_count,
            COUNT(DISTINCT client_id) as clients_count,
            SUM(revenue) as revenue,
            AVG(quote_total) as avg_quote_value
        FROM (
            SELECT 
                quotes.id,
                quotes.client_id,
                quotes.total_ttc as quote_total,
                CASE WHEN quotes.status = 'accepte' THEN quotes.total_ttc ELSE 0 END as revenue,
                CASE 
                    WHEN UPPER(clients.company_name) LIKE '%SA%' OR UPPER(clients.company_name) LIKE '%S.A%' THEN 'Société Anonyme'
                    WHEN UPPER(clients.company_name) LIKE '%SARL%' OR UPPER(clients.company_name) LIKE '%S.A.R.L%' THEN 'SARL'
                    WHEN UPPER(clients.company_name) LIKE '%SNC%' THEN 'SNC'
                    WHEN UPPER(clients.company_name) LIKE '%EIRL%' THEN 'EIRL'
                    WHEN UPPER(clients.company_name) LIKE '%ONG%' OR UPPER(clients.company_name) LIKE '%ASSOCIATION%' THEN 'ONG/Association'
                    WHEN UPPER(clients.company_name) LIKE '%MINISTERE%' OR UPPER(clients.company_name) LIKE '%GOUVERNEMENT%' THEN 'Administration'
                    WHEN UPPER(clients.company_name) LIKE '%BANK%' OR UPPER(clients.company_name) LIKE '%BANQUE%' THEN 'Banque/Finance'
                    WHEN UPPER(clients.company_name) LIKE '%TELECOM%' OR UPPER(clients.company_name) LIKE '%ORANGE%' OR UPPER(clients.company_name) LIKE '%MTN%' THEN 'Télécommunications'
                    ELSE 'Entreprise Privée'
                END as client_type
            FROM quotes 
            INNER JOIN clients ON quotes.client_id = clients.id
            WHERE quotes.created_at BETWEEN ? AND ?
        ) as subquery
        GROUP BY client_type
        ORDER BY quotes_count DESC
    ", [$startDate, $endDate]);

    return collect($results);
}

/**
 * Fallback: Top client types by pattern.
 */
private function getTopClientTypesByPattern(Carbon $startDate, Carbon $endDate): \Illuminate\Support\Collection
{
    $results = DB::select("
        SELECT 
            client_type,
            COUNT(*) as quotes_count,
            SUM(revenue) as revenue,
            SUM(CASE WHEN revenue > 0 THEN 1 ELSE 0 END) as accepted_quotes
        FROM (
            SELECT 
                quotes.id,
                CASE WHEN quotes.status = 'accepte' THEN quotes.total_ttc ELSE 0 END as revenue,
                CASE 
                    WHEN UPPER(clients.company_name) LIKE '%SA%' OR UPPER(clients.company_name) LIKE '%S.A%' THEN 'Société Anonyme'
                    WHEN UPPER(clients.company_name) LIKE '%SARL%' OR UPPER(clients.company_name) LIKE '%S.A.R.L%' THEN 'SARL'
                    WHEN UPPER(clients.company_name) LIKE '%SNC%' THEN 'SNC'
                    WHEN UPPER(clients.company_name) LIKE '%EIRL%' THEN 'EIRL'
                    WHEN UPPER(clients.company_name) LIKE '%ONG%' OR UPPER(clients.company_name) LIKE '%ASSOCIATION%' THEN 'ONG/Association'
                    WHEN UPPER(clients.company_name) LIKE '%MINISTERE%' OR UPPER(clients.company_name) LIKE '%GOUVERNEMENT%' THEN 'Administration'
                    WHEN UPPER(clients.company_name) LIKE '%BANK%' OR UPPER(clients.company_name) LIKE '%BANQUE%' THEN 'Banque/Finance'
                    WHEN UPPER(clients.company_name) LIKE '%TELECOM%' OR UPPER(clients.company_name) LIKE '%ORANGE%' OR UPPER(clients.company_name) LIKE '%MTN%' THEN 'Télécommunications'
                    ELSE 'Entreprise Privée'
                END as client_type
            FROM quotes 
            INNER JOIN clients ON quotes.client_id = clients.id
            WHERE quotes.created_at BETWEEN ? AND ?
        ) as subquery
        GROUP BY client_type
        ORDER BY quotes_count DESC
        LIMIT 8
    ", [$startDate, $endDate]);

    return collect($results);
}
    
}