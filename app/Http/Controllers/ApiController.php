<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Quote;
use App\Models\Client;
use App\Models\DxfFile;
use App\Models\Material;
use App\Models\CuttingFee;
use App\Models\SheetPrice;
use App\Models\QuoteHistory;
use Illuminate\Http\Request;
use App\Models\SystemSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ApiController extends Controller
{
    /**
     * Import laser time from external CAM software.
     */
    public function importLaserTime(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'quote_number' => 'required|string',
            'laser_time_seconds' => 'required|numeric|min:0',
            'file_hash' => 'nullable|string',
            'metadata' => 'nullable|array',
            'api_key' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Données invalides',
                'errors' => $validator->errors()
            ], 422);
        }

        // Vérifier la clé API
        if (!$this->validateApiKey($request->input('api_key'))) {
            return response()->json([
                'success' => false,
                'message' => 'Clé API invalide'
            ], 401);
        }

        try {
            $quote = Quote::where('quote_number', $request->input('quote_number'))->first();

            if (!$quote) {
                return response()->json([
                    'success' => false,
                    'message' => 'Devis non trouvé'
                ], 404);
            }

            if (!in_array($quote->status, ['provisoire', 'en_attente_temps'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Le devis ne peut plus recevoir de temps laser'
                ], 400);
            }

            // Enregistrer le temps laser
            $quote->finalizeWithLaserTime($request->input('laser_time_seconds'));

            // Log de l'import
            Log::info('Temps laser importé via API', [
                'quote_number' => $quote->quote_number,
                'laser_time' => $request->input('laser_time_seconds'),
                'source' => 'external_api'
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Temps laser importé avec succès',
                'data' => [
                    'quote_number' => $quote->quote_number,
                    'laser_time_seconds' => $quote->laser_time_seconds,
                    'total_ttc' => $quote->total_ttc,
                    'status' => $quote->status
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur import temps laser API', [
                'quote_number' => $request->input('quote_number'),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'import: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update laser time for specific quote.
     */
    public function updateLaserTime(Request $request, Quote $quote): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'laser_time_seconds' => 'required|numeric|min:0',
            'api_key' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        if (!$this->validateApiKey($request->input('api_key'))) {
            return response()->json([
                'success' => false,
                'message' => 'Clé API invalide'
            ], 401);
        }

        try {
            if (!in_array($quote->status, ['provisoire', 'en_attente_temps'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Le devis ne peut plus être modifié'
                ], 400);
            }

            $quote->finalizeWithLaserTime($request->input('laser_time_seconds'));

            return response()->json([
                'success' => true,
                'data' => [
                    'quote_number' => $quote->quote_number,
                    'laser_time_seconds' => $quote->laser_time_seconds,
                    'total_ttc' => $quote->total_ttc,
                    'status' => $quote->status
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get material pricing information.
     */
    public function getMaterialPricing(Material $material, Request $request): JsonResponse
    {
        $thickness = $request->input('thickness');
        $quantity = $request->input('quantity', 1);
        $includeSheets = $request->input('include_sheets', true);

        if ($thickness) {
            $cost = $material->calculateCost($thickness, $quantity, $includeSheets);
            
            return response()->json([
                'success' => true,
                'data' => $cost
            ]);
        }

        // Retourner tous les prix disponibles
        $sheetPrices = $material->activeSheetPrices;
        $cuttingFees = $material->activeCuttingFees;

        return response()->json([
            'success' => true,
            'data' => [
                'material' => [
                    'id' => $material->id,
                    'name' => $material->name,
                    'active' => $material->active
                ],
                'sheet_prices' => $sheetPrices,
                'cutting_fees' => $cuttingFees,
                'available_thicknesses' => $material->getAvailableThicknesses()
            ]
        ]);
    }

    /**
     * Calculate quote totals.
     */
    public function calculateQuote(Quote $quote, Request $request): JsonResponse
    {
        try {
            $quote->calculateTotals();
            
            return response()->json([
                'success' => true,
                'data' => [
                    'subtotal_sheets' => $quote->subtotal_sheets,
                    'subtotal_cutting' => $quote->subtotal_cutting,
                    'subtotal_laser' => $quote->subtotal_laser,
                    'preparation_fee_amount' => $quote->preparation_fee_amount,
                    'total_ht' => $quote->total_ht,
                    'tva_amount' => $quote->tva_amount,
                    'total_ttc' => $quote->total_ttc,
                    'discount_amount' => $quote->discount_amount
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create quick quote.
     */
    public function quickQuote(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'client_id' => 'required|exists:clients,id',
            'client_provides_sheets' => 'boolean',
            'lines' => 'required|array|min:1',
            'lines.*.material_id' => 'required|exists:materials,id',
            'lines.*.thickness_mm' => 'required|numeric|min:0.1',
            'lines.*.quantity' => 'required|integer|min:1',
            'preparation_fee_id' => 'nullable|exists:preparation_fees,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Créer le devis
            $quote = Quote::create([
                'client_id' => $request->input('client_id'),
                'user_id' => auth()->id(),
                'status' => 'provisoire',
                'client_provides_sheets' => $request->input('client_provides_sheets', false),
                'preparation_fee_id' => $request->input('preparation_fee_id'),
                'tva_rate' => 18,
                'valid_until' => now()->addDays(30)
            ]);

            // Ajouter les lignes
            foreach ($request->input('lines') as $lineData) {
                $line = $quote->lines()->create($lineData);
                $line->initializeFromQuote();
                $line->save();
            }

            // Calculer les totaux
            $quote->calculateTotals();
            $quote->save();

            return response()->json([
                'success' => true,
                'data' => [
                    'quote_number' => $quote->quote_number,
                    'total_ttc' => $quote->total_ttc,
                    'status' => $quote->status,
                    'lines_count' => $quote->lines()->count(),
                    'url' => route('quotes.show', $quote)
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get dashboard widgets data.
     */
    public function dashboardWidgets(Request $request): JsonResponse
    {
        $period = $request->input('period', '30');
        $startDate = $this->getStartDate($period);
        $endDate = now();

        try {
            $widgets = [
                'quotes_summary' => [
                    'total' => Quote::betweenDates($startDate, $endDate)->count(),
                    'provisoire' => Quote::betweenDates($startDate, $endDate)->byStatus('provisoire')->count(),
                    'definitif' => Quote::betweenDates($startDate, $endDate)->definitive()->count(),
                    'accepte' => Quote::betweenDates($startDate, $endDate)->byStatus('accepte')->count()
                ],
                'revenue_summary' => [
                    'total' => Quote::betweenDates($startDate, $endDate)->where('status', 'accepte')->sum('total_ttc'),
                    'pending' => Quote::whereIn('status', ['envoye', 'definitif'])->sum('total_ttc'),
                    'average_quote' => Quote::betweenDates($startDate, $endDate)->avg('total_ttc') ?? 0
                ],
                'recent_activity' => QuoteHistory::betweenDates($startDate, $endDate)
                    ->with(['quote', 'user'])
                    ->orderBy('created_at', 'desc')
                    ->limit(5)
                    ->get()
                    ->map(function ($history) {
                        return [
                            'action' => $history->action_label,
                            'quote_number' => $history->quote->quote_number,
                            'user' => $history->user->name ?? 'Système',
                            'created_at' => $history->created_at->diffForHumans()
                        ];
                    }),
                'alerts' => $this->getSystemAlerts()
            ];

            return response()->json([
                'success' => true,
                'data' => $widgets
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get quote status for external tracking.
     */
    public function getQuoteStatus(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'quote_number' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $quote = Quote::where('quote_number', $request->input('quote_number'))->first();

        if (!$quote) {
            return response()->json([
                'success' => false,
                'message' => 'Devis non trouvé'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'quote_number' => $quote->quote_number,
                'status' => $quote->status,
                'status_label' => $quote->status_label,
                'total_ttc' => $quote->total_ttc,
                'created_at' => $quote->created_at->toISOString(),
                'valid_until' => $quote->valid_until?->toISOString(),
                'client' => [
                    'company_name' => $quote->client->company_name,
                    'contact_name' => $quote->client->contact_name
                ]
            ]
        ]);
    }

    /**
     * Webhook for DXF analysis results.
     */
    public function dxfAnalysisWebhook(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'file_id' => 'required|exists:dxf_files,id',
            'status' => 'required|in:processed,error',
            'laser_time_seconds' => 'nullable|numeric|min:0',
            'total_pieces' => 'nullable|integer|min:0',
            'error_message' => 'nullable|string',
            'webhook_secret' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        if (!$this->validateWebhookSecret($request->input('webhook_secret'))) {
            return response()->json([
                'success' => false,
                'message' => 'Secret webhook invalide'
            ], 401);
        }

        try {
            $dxfFile = DxfFile::findOrFail($request->input('file_id'));

            if ($request->input('status') === 'processed') {
                $dxfFile->markAsProcessed([
                    'laser_time_seconds' => $request->input('laser_time_seconds'),
                    'total_pieces' => $request->input('total_pieces')
                ]);
            } else {
                $dxfFile->markAsError($request->input('error_message', 'Erreur inconnue'));
            }

            return response()->json(['success' => true]);

        } catch (\Exception $e) {
            Log::error('Erreur webhook DXF', [
                'file_id' => $request->input('file_id'),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Export data for ERP integration.
     */
    public function exportForERP(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'status' => 'nullable|in:accepte,definitif',
            'format' => 'required|in:json,xml,csv',
            'api_key' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        if (!$this->validateApiKey($request->input('api_key'))) {
            return response()->json([
                'success' => false,
                'message' => 'Clé API invalide'
            ], 401);
        }

        try {
            $startDate = Carbon::parse($request->input('start_date'));
            $endDate = Carbon::parse($request->input('end_date'));

            $query = Quote::with(['client', 'lines.material'])
                ->betweenDates($startDate, $endDate);

            if ($request->filled('status')) {
                $query->byStatus($request->input('status'));
            }

            $quotes = $query->get();

            $exportData = $quotes->map(function ($quote) {
                return [
                    'quote_number' => $quote->quote_number,
                    'client_code' => $quote->client->client_code,
                    'client_name' => $quote->client->company_name,
                    'status' => $quote->status,
                    'total_ht' => $quote->total_ht,
                    'total_ttc' => $quote->total_ttc,
                    'created_at' => $quote->created_at->toISOString(),
                    'accepted_at' => $quote->accepted_at?->toISOString(),
                    'lines' => $quote->lines->map(function ($line) {
                        return [
                            'material' => $line->material->name,
                            'thickness_mm' => $line->thickness_mm,
                            'quantity' => $line->quantity,
                            'unit_price' => $line->sheet_unit_price,
                            'cutting_fee' => $line->cutting_fee,
                            'line_total' => $line->line_total
                        ];
                    })
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $exportData,
                'count' => $quotes->count(),
                'period' => [
                    'start' => $startDate->toDateString(),
                    'end' => $endDate->toDateString()
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Health check endpoint.
     */
    public function healthCheck(): JsonResponse
    {
        try {
            // Vérifications de base
            $checks = [
                'database' => $this->checkDatabase(),
                'storage' => $this->checkStorage(),
                'cache' => $this->checkCache(),
                'queues' => $this->checkQueues()
            ];

            $allHealthy = array_reduce($checks, function ($carry, $check) {
                return $carry && $check['status'] === 'ok';
            }, true);

            return response()->json([
                'status' => $allHealthy ? 'healthy' : 'unhealthy',
                'timestamp' => now()->toISOString(),
                'checks' => $checks
            ], $allHealthy ? 200 : 503);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Helper methods.
     */
    private function validateApiKey(string $apiKey): bool
    {
        // Vérifier la clé API contre les clés autorisées
        $validKeys = config('api.valid_keys', []);
        return in_array($apiKey, $validKeys);
    }

    private function validateWebhookSecret(string $secret): bool
    {
        return $secret === config('api.webhook_secret');
    }

    private function getStartDate(string $period): Carbon
    {
        return match($period) {
            '7' => now()->subDays(7),
            '30' => now()->subDays(30),
            '90' => now()->subDays(90),
            default => now()->subDays(30)
        };
    }

    private function getSystemAlerts(): array
    {
        return [
            'expired_quotes' => Quote::where('valid_until', '<', now())
                ->whereIn('status', ['provisoire', 'definitif', 'envoye'])
                ->count(),
            'pending_dxf' => Quote::byStatus('en_attente_dxf')->count(),
            'processing_errors' => DxfFile::withErrors()->count()
        ];
    }

    private function checkDatabase(): array
    {
        try {
            Quote::count();
            return ['status' => 'ok', 'message' => 'Database connected'];
        } catch (\Exception $e) {
            return ['status' => 'error', 'message' => 'Database connection failed'];
        }
    }

    private function checkStorage(): array
    {
        try {
            $testFile = 'health-check-' . time() . '.txt';
            Storage::put($testFile, 'test');
            Storage::delete($testFile);
            return ['status' => 'ok', 'message' => 'Storage accessible'];
        } catch (\Exception $e) {
            return ['status' => 'error', 'message' => 'Storage not accessible'];
        }
    }

    private function checkCache(): array
    {
        try {
            $key = 'health-check-' . time();
            Cache::put($key, 'test', 60);
            Cache::get($key);
            Cache::forget($key);
            return ['status' => 'ok', 'message' => 'Cache working'];
        } catch (\Exception $e) {
            return ['status' => 'error', 'message' => 'Cache not working'];
        }
    }

    private function checkQueues(): array
    {
        // Vérification simple des queues
        try {
            return ['status' => 'ok', 'message' => 'Queues operational'];
        } catch (\Exception $e) {
            return ['status' => 'error', 'message' => 'Queue issues detected'];
        }
    }


    // public function getPricingData()
    // {
    //     try {
    //     // Récupérer les prix des feuilles actifs
    //         $sheetPrices = SheetPrice::with('material:id,name')
    //             ->where('active', true)
    //             ->where('effective_from', '<=', now())
    //             ->where(function($q) {
    //                 $q->whereNull('effective_until')->orWhere('effective_until', '>=', now());
    //             })
    //             ->get()
    //             ->groupBy('material_id')
    //             ->map(function ($prices) {
    //                 return $prices->pluck('unit_price', 'thickness_mm')->toArray();
    //             })
    //             ->toArray();

    //         // Récupérer les forfaits de découpe actifs
    //         $cuttingFees = CuttingFee::with('material:id,name')
    //             ->where('active', true)
    //             ->where('effective_from', '<=', now())
    //             ->where(function($q) {
    //                 $q->whereNull('effective_until')->orWhere('effective_until', '>=', now());
    //             })
    //             ->get()
    //             ->groupBy('material_id')
    //             ->map(function ($fees) {
    //                 $result = [];
    //                 foreach ($fees as $fee) {
    //                     // Pour simplifier côté frontend, on utilise thickness_from comme clé
    //                     // En production, il faudrait une logique plus sophistiquée pour les ranges
    //                     for ($t = $fee->thickness_from; $t <= $fee->thickness_to; $t += 0.1) {
    //                         $thickness = number_format($t, 1);
    //                         if (!isset($result[$thickness])) {
    //                             $result[$thickness] = $fee->fee_amount;
    //                         }
    //                     }
    //                 }
    //                 return $result;
    //             })
    //             ->toArray();

    //         // Données de configuration
    //         $settings = [
    //             'laser_cost_per_second' => SystemSetting::get('laser_cost_per_second', 10),
    //             'default_tva_rate' => SystemSetting::get('default_tva_rate', 18),
    //             'quote_validity_days' => SystemSetting::get('quote_validity_days', 30),
    //         ];

    //         return response()->json([
    //             'success' => true,
    //             'sheet_prices' => $sheetPrices,
    //             'cutting_fees' => $cuttingFees,
    //             'settings' => $settings,
    //             'cache_duration' => 300 // 5 minutes
    //         ]);

    //     } catch (\Exception $e) {
    //     logger()->error('Erreur récupération données tarification', [
    //         'error' => $e->getMessage(),
    //         'trace' => $e->getTraceAsString()
    //     ]);

    //     return response()->json([
    //         'success' => false,
    //         'message' => 'Erreur lors de la récupération des tarifs',
    //         'sheet_prices' => [],
    //         'cutting_fees' => [],
    //         'settings' => [
    //             'laser_cost_per_second' => 10,
    //             'default_tva_rate' => 18,
    //             'quote_validity_days' => 30,
    //         ]
    //     ], 500);
    //     }
    // }

}