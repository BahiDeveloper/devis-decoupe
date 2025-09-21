<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Quote;
use App\Models\Client;
use App\Models\DxfFile;
use App\Models\Material;
use App\Models\QuoteLine;
use Illuminate\View\View;
use App\Models\CuttingFee;
use App\Models\SheetPrice;
use App\Models\QuoteHistory;
use Illuminate\Http\Request;
use App\Models\SystemSetting;
use App\Helpers\CompanyHelper;
use App\Models\PreparationFee;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use App\Http\Requests\QuoteRequest;
use App\Models\CompanyInfo;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class QuoteController extends Controller
{

    protected $company;

    public function __construct()
    {
        // $this->company = CompanyHelper::get();
        $this->company = CompanyInfo::get();
    }

    public function index(Request $request): View
    {
        $query = Quote::with(['client', 'user', 'preparationFee'])
            ->withCount(['lines', 'dxfFiles']);

        // 🆕 RESTRICTION PAR UTILISATEUR (sauf admin/super-admin)
        $user = auth()->user();
        $isAdmin = $user->hasRole(['admin', 'super-admin', 'bureau-etude']) || $user->can('view-all-quotes');
        
        if (!$isAdmin) {
            // Utilisateur normal : seulement ses devis
            $query->where('user_id', $user->id);
        }

        // Filtres
        if ($request->filled('status')) {
            if ($request->status === 'all') {
                // Pas de filtre
            } else {
                $query->byStatus($request->status);
            }
        }
    
        if ($request->filled('client_id')) {
            $query->where('client_id', $request->client_id);
        }

        if ($request->filled('user_id')) {
            // 🆕 FILTRE USER_ID seulement pour admins
            if ($isAdmin) {
                $query->where('user_id', $request->user_id);
            }
        }

        if ($request->filled('sheet_mode')) {
            $query->bySheetMode($request->sheet_mode === 'client');
        }

        if ($request->filled('search')) {
            $query->search($request->search);
        }

        if ($request->filled('date_from') && $request->filled('date_to')) {
            $query->betweenDates(
                Carbon::parse($request->date_from),
                Carbon::parse($request->date_to)
            );
        }

        if ($request->filled('amount_from') && $request->filled('amount_to')) {
            $query->whereBetween('total_ttc', [
                $request->amount_from,
                $request->amount_to
            ]);
        }

        // Tri
        $sortField = $request->input('sort', 'created_at');
        $sortDirection = $request->input('direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $quotes = $query->paginate(20)->withQueryString();

        // Données pour les filtres
        $clients = Client::where('active', true)->orderBy('name', 'asc')->get();
        $statuses = [
            'brouillon' => 'Brouillon',
            'provisoire' => 'Provisoire', 
            'en_attente_dxf' => 'En attente DXF',
            'en_attente_temps' => 'En attente analyse',
            'definitif' => 'Définitif',
            'envoye' => 'Envoyé',
            'accepte' => 'Accepté',
            'refuse' => 'Refusé',
            'expire' => 'Expiré',
            'annule' => 'Annulé'
        ];

        // 🆕 STATISTIQUES ADAPTÉES PAR UTILISATEUR
        $statsKey = $isAdmin ? 'quote_stats_admin' : "quote_stats_user_{$user->id}";
        
        $stats = Cache::remember($statsKey, 300, function () use ($isAdmin, $user) {
            $baseQuery = $isAdmin ? Quote::query() : Quote::where('user_id', $user->id);
            
            return [
                'total' => $baseQuery->count(),
                'provisoire' => (clone $baseQuery)->where('status', 'provisoire')->count(),
                'definitif' => (clone $baseQuery)->whereIn('status', ['definitif', 'envoye', 'accepte'])->count(),
                'accepte' => (clone $baseQuery)->where('status', 'accepte')->count(),
                'total_value' => (clone $baseQuery)->whereIn('status', ['definitif', 'envoye', 'accepte'])->sum('total_ttc'),
                'average_value' => (clone $baseQuery)->whereIn('status', ['definitif', 'envoye', 'accepte'])->avg('total_ttc') ?? 0
            ];
        });

        return view('quotes.index', compact('quotes', 'clients', 'statuses', 'stats', 'isAdmin'));
    }

   
    // vue de création de devis
    // public function create(Request $request): View 
    public function create(Request $request): View|RedirectResponse
    {     
        
        try {         
            // Clients actifs         
            $clients = Client::where('active', true)             
                ->orderBy('company_name', 'asc')             
                ->select('id', 'client_code', 'company_name', 'contact_name', 'email', 'phone', 'client_type')             
                ->get();          

            // Matériaux actifs         
            $materials = Material::where('active', true)             
                ->orderBy('sort_order', 'asc')             
                ->select('id', 'name', 'slug', 'color_code')             
                ->get();          

            // Frais de préparation actifs         
            $preparationFees = PreparationFee::where('active', true)             
                ->where('effective_from', '<=', now())             
                ->where(function($q) {                 
                    $q->whereNull('effective_until')->orWhere('effective_until', '>=', now());             
                })             
                ->orderBy('sort_order', 'asc')             
                ->select('id', 'level', 'display_name', 'description', 'fee_amount')             
                ->get();


            // 🆕 PRIX DES FEUILLES par matériau et épaisseur AVEC TAILLES
            $sheetPrices = SheetPrice::with(['material', 'sheetSize'])
                ->where('active', true)
                ->where('effective_from', '<=', now())
                ->where(function($q) {
                    $q->whereNull('effective_until')->orWhere('effective_until', '>=', now());
                })
                ->get()
                ->groupBy('material_id')
                ->map(function ($prices) {
                    return $prices->keyBy('thickness_mm')
                        ->map(function ($price) {
                            return [
                                'unit_price' => $price->unit_price,
                                'size_designation' => $price->sheetSize->designation,
                                'display_text' => "Ép: {$price->thickness_mm}mm - {$price->sheetSize->designation} - " . number_format($price->unit_price, 0, ',', ' ') . ' FCFA'
                            ];
                        });
                });

            // 🆕 FORFAITS DE DÉCOUPE par matériau et épaisseur
            $cuttingFees = CuttingFee::with('material')
                ->where('active', true)
                ->where('effective_from', '<=', now())
                ->where(function($q) {
                    $q->whereNull('effective_until')->orWhere('effective_until', '>=', now());
                })
                ->get()
                ->groupBy('material_id')
                ->map(function ($fees) {
                    return $fees->keyBy('thickness_from')
                        ->map(function ($fee) {
                            return $fee->fee_amount;
                        });
                });


            // 🚀 MODIFICATION PRINCIPALE - Épaisseurs avec tailles de feuilles
            $availableThicknesses = SheetPrice::with('sheetSize')
                ->where('active', true)
                ->where('effective_from', '<=', now())
                ->where(function($q) {
                    $q->whereNull('effective_until')->orWhere('effective_until', '>=', now());
                })
                ->select('material_id', 'thickness_mm', 'size_id')
                ->get()
                ->groupBy('material_id')
                ->map(function ($thicknesses) {
                    return $thicknesses->map(function ($thickness) {
                        return [
                            'value' => $thickness->thickness_mm,
                            'label' => $thickness->thickness_mm . ' - ' . $thickness->sheetSize->designation,
                            'designation' => $thickness->sheetSize->designation
                        ];
                    })->sortBy('value')->values();
                });


            // dd($availableThicknesses);
            // Client pré-sélectionné si passé en paramètre         
            $selectedClient = null;         
            if ($request->filled('client_id')) {             
                $selectedClient = Client::where('active', true)                 
                    ->find($request->client_id);         
            }          

            // Paramètres système         
            // $defaults = [             
            //     'tva_rate' => SystemSetting::get('default_tva_rate', 18),             
            //     'laser_cost_per_second' => SystemSetting::get('laser_cost_per_second', 10),             
            //     'validity_days' => SystemSetting::get('quote_validity_days', 30),             
            //     'quote_prefix' => SystemSetting::get('quote_number_prefix', 'DV'),
            //     'preparation_processing_time_hours' => SystemSetting::get('preparation_processing_time_hours', 24),
            // ];  
            
            // dd($this->company);
            $defaults = [             
                'tva_rate' => $this->company? $this->company->tva_rate : 18,  // ← Au lieu de SystemSetting::get()
                'laser_cost_per_second' => $this->company ? $this->company->laser_cost_per_second : 10,
                'validity_days' => $this->company ? $this->company->quote_validity_days : 30,
                // 'quote_prefix' => company::get('quote_number_prefix', 'DV'),
                'quote_prefix' => $this->company ? $this->company->quote_number_prefix : 'DV',
                
            ];

            // dd([
            //     'company_laser_cost' => $this->company ? $this->company->laser_cost_per_second : 'NO_COMPANY',
            //     'defaults' => $defaults,
            //     'company_object' => $this->company
            // ]);

            // Statistiques rapides pour info         
            $stats = Cache::remember('quote_create_stats', 300, function () {             
                return [                 
                    'total_clients' => Client::where('active', true)->count(),                 
                    'total_materials' => Material::where('active', true)->count(),                 
                    'recent_quotes' => Quote::where('created_at', '>=', now()->subDays(7))->count(),
                    'total_active_prices' => SheetPrice::where('active', true)->count(),
                    'total_cutting_fees' => CuttingFee::where('active', true)->count(),
                ];         
            });          

            return view('quotes.create', compact(             
                'clients',              
                'materials',              
                'preparationFees',
                'sheetPrices',           // 🆕
                'cuttingFees',           // 🆕  
                'availableThicknesses',  // 🆕
                'selectedClient',              
                'defaults',             
                'stats'         
            ));      

        } catch (\Exception $e) {         
            logger()->error('Erreur chargement formulaire création devis', [             
                'error' => $e->getMessage(),             
                'user_id' => auth()->id()         
            ]);          
            return redirect()->route('quotes.index')->with('error', 'Erreur lors du chargement du formulaire de création.');
     
        } 
    }


    /**
     * Show quotes by specific status.
     */
    public function byStatus(string $status): View
    {
        $quotes = Quote::with(['client', 'user'])
            ->byStatus($status)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        $statusLabel = Quote::find(1)?->status_label ?? ucfirst($status);

        return view('quotes.by-status', compact('quotes', 'status', 'statusLabel'));
    }

    /**
     * API endpoint pour récupérer les données de tarification
     * Utilisé par le frontend pour les calculs en temps réel
     */
    // public function getPricingData(): JsonResponse
    // {
    //     try {
    //         // Cache des données de tarification pour 5 minutes
    //         $pricingData = Cache::remember('pricing_data_api', 300, function () {
                
    //             // Prix des feuilles groupés par matériau
    //             $sheetPrices = SheetPrice::with('material:id,name')
    //                 ->where('active', true)
    //                 ->where('effective_from', '<=', now())
    //                 ->where(function($q) {
    //                     $q->whereNull('effective_until')->orWhere('effective_until', '>=', now());
    //                 })
    //                 ->get()
    //                 ->groupBy('material_id')
    //                 ->map(function ($prices) {
    //                     return $prices->pluck('unit_price', 'thickness_mm')->toArray();
    //                 })
    //                 ->toArray();

    //             // Forfaits de découpe - mapping simplifié pour le frontend
    //             $cuttingFees = CuttingFee::with('material:id,name')
    //                 ->where('active', true)
    //                 ->where('effective_from', '<=', now())
    //                 ->where(function($q) {
    //                     $q->whereNull('effective_until')->orWhere('effective_until', '>=', now());
    //                 })
    //                 ->get()
    //                 ->groupBy('material_id')
    //                 ->map(function ($fees) {
    //                     $result = [];
    //                     foreach ($fees as $fee) {
    //                         // Mapping des ranges vers des épaisseurs spécifiques
    //                         // En production, utiliser une logique plus sophistiquée
    //                         $thicknesses = [0.8, 1.0, 1.2, 1.5, 1.7, 2.0, 3.0, 4.0, 5.0, 6.0, 7.0, 8.0, 8.9, 10.0, 12.0, 15.0];
                            
    //                         foreach ($thicknesses as $thickness) {
    //                             if ($thickness >= $fee->thickness_from && $thickness <= $fee->thickness_to) {
    //                                 $result[strval($thickness)] = $fee->fee_amount;
    //                             }
    //                         }
    //                     }
    //                     return $result;
    //                 })
    //                 ->toArray();

    //             return [
    //                 'sheet_prices' => $sheetPrices,
    //                 'cutting_fees' => $cuttingFees,
    //                 'generated_at' => now()->toISOString()
    //             ];
    //         });

    //         // Paramètres système
    //         $settings = [
    //             'laser_cost_per_second' => SystemSetting::get('laser_cost_per_second', 10),
    //             'default_tva_rate' => SystemSetting::get('default_tva_rate', 18),
    //             'quote_validity_days' => SystemSetting::get('quote_validity_days', 30),
    //         ];

    //         return response()->json([
    //             'success' => true,
    //             'sheet_prices' => $pricingData['sheet_prices'],
    //             'cutting_fees' => $pricingData['cutting_fees'],
    //             'settings' => $settings,
    //             'cache_info' => [
    //                 'generated_at' => $pricingData['generated_at'],
    //                 'expires_in' => 300
    //             ]
    //         ]);

    //     } catch (\Exception $e) {
    //         logger()->error('Erreur API données tarification', [
    //             'error' => $e->getMessage(),
    //             'trace' => $e->getTraceAsString(),
    //             'user_id' => auth()->id() ?? 'anonymous'
    //         ]);

    //         // Fallback avec données de base
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Erreur lors de la récupération des tarifs',
    //             'sheet_prices' => [],
    //             'cutting_fees' => [],
    //             'settings' => [
    //                 'laser_cost_per_second' => 10,
    //                 'default_tva_rate' => 18,
    //                 'quote_validity_days' => 30,
    //             ]
    //         ], 500);
    //     }
    // }


    /**
     * Validate pricing data for a quote line
     * Méthode utilitaire pour validation côté serveur
     */
    public function validateQuoteLinePricing(array $lineData, bool $clientProvidesSheets): array
    {
        $errors = [];
        $materialId = $lineData['material_id'];
        $thickness = $lineData['thickness_mm'];

        // Vérifier le matériau
        $material = Material::where('id', $materialId)->where('active', true)->first();
        if (!$material) {
            $errors[] = "Matériau non trouvé ou inactif";
            return $errors;
        }

        // Vérifier le prix des feuilles si nécessaire
        if (!$clientProvidesSheets) {
            $sheetPrice = SheetPrice::where('material_id', $materialId)
                ->where('thickness_mm', $thickness)
                ->where('active', true)
                ->where('effective_from', '<=', now())
                ->where(function($q) {
                    $q->whereNull('effective_until')->orWhere('effective_until', '>=', now());
                })
                ->first();

            if (!$sheetPrice) {
                $errors[] = "Prix feuille non trouvé pour {$material->name} {$thickness}mm";
            }
        }

        // Vérifier le forfait de découpe
        $cuttingFee = CuttingFee::where('material_id', $materialId)
            ->where('thickness_from', '<=', $thickness)
            ->where('thickness_to', '>=', $thickness)
            ->where('active', true)
            ->where('effective_from', '<=', now())
            ->where(function($q) {
                $q->whereNull('effective_until')->orWhere('effective_until', '>=', now());
            })
            ->first();

        if (!$cuttingFee) {
            $errors[] = "Forfait découpe non trouvé pour {$material->name} {$thickness}mm";
        }

        return $errors;
    }

    /**
     * Get available thicknesses for a material
     * Endpoint API pour populer les selects d'épaisseur
     */
    public function getAvailableThicknesses(Material $material): JsonResponse
    {
        try {
            $thicknesses = SheetPrice::where('material_id', $material->id)
                ->where('active', true)
                ->where('effective_from', '<=', now())
                ->where(function($q) {
                    $q->whereNull('effective_until')->orWhere('effective_until', '>=', now());
                })
                ->distinct()
                ->orderBy('thickness_mm')
                ->pluck('thickness_mm')
                ->map(function($thickness) {
                    return number_format($thickness, 1);
                })
                ->unique()
                ->values()
                ->toArray();

            return response()->json([
                'success' => true,
                'material' => [
                    'id' => $material->id,
                    'name' => $material->name
                ],
                'thicknesses' => $thicknesses
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des épaisseurs'
            ], 500);
        }
    }


    // méthode de création de devis
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        logger()->info('=== DÉBUT CRÉATION DEVIS ===', [
            'content_type' => $request->header('Content-Type'),
            'method' => $request->method(),
            'is_draft' => $request->input('is_draft', false), // 🆕
            'all_data' => $request->all(),
        ]);

        // === RÉCUPÉRATION DES DONNÉES ===
        $inputData = $request->isJson() ? $request->json()->all() : $request->all();
        $inputData = $this->normalizeBooleanFields($inputData);
        
        // 🆕 DÉTECTION MODE BROUILLON
        $isDraft = $request->boolean('is_draft', false);
        
        logger()->info('Mode de sauvegarde détecté', [
            'is_draft' => $isDraft,
            'mode' => $isDraft ? 'BROUILLON' : 'NORMAL'
        ]);

        // === 🆕 RÈGLES DE VALIDATION ADAPTÉES ===
        if ($isDraft) {
            // VALIDATION SOUPLE POUR BROUILLON
            $rules = [
                'client_provides_sheets' => 'nullable|boolean',
                'preparation_fee_id' => 'nullable|exists:preparation_fees,id',
                'notes' => 'nullable|string|max:1000',
                
                // Client optionnel pour brouillon
                'client_id' => 'nullable|exists:clients,id',
                'new_client' => 'nullable|array',
                
                // Lignes plus souples
                'lines' => 'required|array|min:1',
                'lines.*.material_id' => 'nullable|exists:materials,id',
                'lines.*.thickness_mm' => 'nullable|numeric|min:0.1|max:50',
                'lines.*.quantity' => 'nullable|integer|min:1|max:1000',
                'lines.*.line_type' => 'nullable|in:sheet_and_cutting,cutting_only',
                'lines.*.sheet_unit_price' => 'nullable|numeric|min:0',
                'lines.*.cutting_fee' => 'nullable|numeric|min:0',
                'lines.*.laser_time_per_sheet' => 'nullable|numeric|min:0',
                'lines.*.include_sheet_price' => 'nullable|boolean',
                'lines.*.dxf_file' => 'nullable|file|extensions:dxf|max:10240',
            ];
            
            // Validation client nouveau plus souple pour brouillon
            if (isset($inputData['new_client']['client_type'])) {
                $clientType = $inputData['new_client']['client_type'];
                
                if ($clientType === 'entreprise') {
                    $rules['new_client.company_name'] = 'nullable|string|max:255';
                    $rules['new_client.address'] = 'nullable|string|max:500';
                    $rules['new_client.contact_name'] = 'nullable|string|max:255';
                    $rules['new_client.phone'] = 'nullable|string|max:20';
                    $rules['new_client.city'] = 'nullable|string|max:100';
                } elseif ($clientType === 'particulier') {
                    $rules['new_client.name'] = 'nullable|string|max:255';
                    $rules['new_client.phone'] = 'nullable|string|max:20';
                    $rules['new_client.address'] = 'nullable|string|max:500';
                    $rules['new_client.city'] = 'nullable|string|max:100';
                }
                
                $rules['new_client.email'] = 'nullable|email|max:255';
                $rules['new_client.client_type'] = 'nullable|in:particulier,entreprise,administration';
            }
            
        } else {
            // VALIDATION STRICTE POUR DEVIS NORMAL (code existant)
            $rules = [
                'client_provides_sheets' => 'required|boolean',
                'preparation_fee_id' => 'nullable|exists:preparation_fees,id',
                'notes' => 'nullable|string|max:1000',
                
                // Client existant OU nouveau client
                'client_id' => 'nullable|exists:clients,id',
                'new_client' => 'nullable|array',
                
                // Lignes de devis
                'lines' => 'required|array|min:1',
                'lines.*.material_id' => 'required|exists:materials,id',
                'lines.*.thickness_mm' => 'required|numeric|min:0.1|max:50',
                'lines.*.quantity' => 'required|integer|min:1|max:1000',
                'lines.*.line_type' => 'required|in:sheet_and_cutting,cutting_only',
                'lines.*.sheet_unit_price' => 'nullable|numeric|min:0',
                'lines.*.cutting_fee' => 'nullable|numeric|min:0',
                'lines.*.laser_time_per_sheet' => 'nullable|numeric|min:0',
                'lines.*.include_sheet_price' => 'required|boolean',
                'lines.*.dxf_file' => 'nullable|file|extensions:dxf|max:10240',
            ];
            
            // Validation client strict (code existant)...
            if (isset($inputData['new_client']['client_type'])) {
                $clientType = $inputData['new_client']['client_type'];
                
                if ($clientType === 'entreprise') {
                    $rules['new_client.company_name'] = 'required|string|max:255';
                    $rules['new_client.address'] = 'required|string|max:500';
                    $rules['new_client.contact_name'] = 'required|string|max:255';
                    $rules['new_client.phone'] = 'required|string|max:20';
                    $rules['new_client.city'] = 'required|string|max:100';
                    $rules['new_client.email'] = 'nullable|email|max:255|unique:clients,email';
                    $rules['new_client.postal_code'] = 'nullable|string|max:20';
                    
                } elseif ($clientType === 'particulier') {
                    $rules['new_client.name'] = 'required|string|max:255';
                    $rules['new_client.phone'] = 'required|string|max:20';
                    $rules['new_client.address'] = 'nullable|string|max:500';
                    $rules['new_client.city'] = 'required|string|max:100';
                    $rules['new_client.email'] = 'nullable|email|max:255|unique:clients,email';
                    $rules['new_client.contact_name'] = 'nullable|string|max:255';
                    $rules['new_client.postal_code'] = 'nullable|string|max:20';
                }
                
                $rules['new_client.client_type'] = 'required|in:particulier,entreprise,administration';
            }
        }

        // === VALIDATION ===
        $validator = Validator::make($inputData, $rules);

        if ($validator->fails()) {
            logger()->warning('Validation échouée', [
                'is_draft' => $isDraft,
                'errors' => $validator->errors()->toArray(),
                'input_data' => $inputData
            ]);

            if ($request->wantsJson()) {
                $friendlyErrors = $this->formatValidationErrors($validator->errors());
                
                return response()->json([
                    'success' => false,
                    'message' => $isDraft ? 
                        'Certains champs contiennent des erreurs.' : 
                        'Veuillez corriger les erreurs suivantes :',
                    'errors' => $validator->errors(),
                    'friendly_message' => $friendlyErrors,
                    'validation_failed' => true
                ], 422);
            }

            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        // === 🆕 VALIDATION LOGIQUE ADAPTÉE ===
        if (!$isDraft) {
            // VALIDATION STRICTE SEULEMENT POUR DEVIS NORMAL
            $hasExistingClient = !empty($validated['client_id'] ?? null);
            $hasNewClient = !empty($validated['new_client'] ?? null);

            if (!$hasExistingClient && !$hasNewClient) {
                return response()->json([
                    'success' => false,
                    'message' => 'Un client existant ou un nouveau client doit être spécifié.',
                    'errors' => ['client' => ['Client requis']],
                    'validation_failed' => true
                ], 422);
            }

            if ($hasExistingClient && $hasNewClient) {
                return response()->json([
                    'success' => false,
                    'message' => 'Vous ne pouvez pas sélectionner un client existant ET créer un nouveau client.',
                    'errors' => ['client' => ['Conflit client']],
                    'validation_failed' => true
                ], 422);
            }

            // Validation cohérence mode feuilles pour devis normal
            $clientProvidesSheets = $validated['client_provides_sheets'];
            
            foreach ($validated['lines'] as $index => $line) {
                $expectedLineType = $clientProvidesSheets ? 'cutting_only' : 'sheet_and_cutting';
                $expectedIncludeSheet = !$clientProvidesSheets;
                
                if ($line['line_type'] !== $expectedLineType) {
                    return response()->json([
                        'success' => false,
                        'message' => "Ligne " . ($index + 1) . ": Type de ligne incohérent avec le mode feuilles.",
                        'errors' => ["lines.{$index}.line_type" => ['Type de ligne invalide']],
                        'validation_failed' => true
                    ], 422);
                }
                
                if ($line['include_sheet_price'] !== $expectedIncludeSheet) {
                    return response()->json([
                        'success' => false,
                        'message' => "Ligne " . ($index + 1) . ": Prix feuille incohérent avec le mode feuilles.",
                        'errors' => ["lines.{$index}.include_sheet_price" => ['Prix feuille invalide']],
                        'validation_failed' => true
                    ], 422);
                }
            }
        }

        try {
            DB::beginTransaction();
            
            $client = null;
            $clientWasCreated = false;
            
            // === ÉTAPE 1: GESTION DU CLIENT (optionnel pour brouillon) ===
            $hasExistingClient = !empty($validated['client_id'] ?? null);
            $hasNewClient = !empty($validated['new_client'] ?? null);
            
            if ($hasExistingClient) {
                // Client existant
                logger()->info('Utilisation client existant', ['client_id' => $validated['client_id']]);
                $client = Client::findOrFail($validated['client_id']);
                
            } elseif ($hasNewClient) {
                // Nouveau client à créer
                logger()->info('Création nouveau client', [
                    'client_type' => $validated['new_client']['client_type'] ?? 'non_specifie',
                    'name_or_company' => $validated['new_client']['name'] ?? $validated['new_client']['company_name'] ?? 'non_specifie'
                ]);
                
                // 🆕 GESTION SPÉCIALE POUR BROUILLON
                if ($isDraft && (!isset($validated['new_client']['client_type']) || !$validated['new_client']['client_type'])) {
                    // Pour un brouillon, créer un client temporaire
                    $clientData = [
                        'name' => 'Client temporaire - ' . now()->format('Y-m-d H:i'),
                        'company_name' => null,
                        'contact_name' => null,
                        'client_type' => 'particulier',
                        'email' => null,
                        'phone' => $validated['new_client']['phone'] ?? null,
                        'address' => $validated['new_client']['address'] ?? null,
                        'city' => $validated['new_client']['city'] ?? 'Abidjan',
                        'postal_code' => null,
                        'country' => 'Côte d\'Ivoire',
                        'payment_days' => 30,
                        'discount_rate' => 0,
                        'active' => true,
                        'email_notifications' => false
                    ];
                } else {
                    // Client normal (code existant)
                    if ($validated['new_client']['client_type'] === 'particulier') {
                        $clientData = [
                            'name' => $validated['new_client']['name'],
                            'company_name' => null,
                            'contact_name' => $validated['new_client']['contact_name'] ?? null,
                            'client_type' => 'particulier',
                            'email' => $validated['new_client']['email'] ?? null,
                            'phone' => $validated['new_client']['phone'],
                            'address' => $validated['new_client']['address'],
                            'city' => $validated['new_client']['city'],
                            'postal_code' => $validated['new_client']['postal_code'] ?? null,
                            'country' => 'Côte d\'Ivoire',
                            'payment_days' => 30,
                            'discount_rate' => 0,
                            'active' => true,
                            'email_notifications' => true
                        ];
                    } else {
                        $clientData = [
                            'name' => $validated['new_client']['company_name'],
                            'company_name' => $validated['new_client']['company_name'],
                            'contact_name' => $validated['new_client']['contact_name'],
                            'client_type' => 'entreprise',
                            'email' => $validated['new_client']['email'] ?? null,
                            'phone' => $validated['new_client']['phone'],
                            'address' => $validated['new_client']['address'],
                            'city' => $validated['new_client']['city'],
                            'postal_code' => $validated['new_client']['postal_code'] ?? null,
                            'country' => 'Côte d\'Ivoire',
                            'payment_days' => 30,
                            'discount_rate' => 0,
                            'active' => true,
                            'email_notifications' => true
                        ];
                    }
                }
                
                $client = Client::create($clientData);
                $clientWasCreated = true;
                
                logger()->info('Nouveau client créé', [
                    'client_id' => $client->id,
                    'client_code' => $client->client_code ?? 'N/A',
                    'name_or_company' => $client->name
                ]);
            }

            // === SUITE : CRÉATION DEVIS ===
            logger()->info('Création du devis principal');
            

            $quoteData = [
                'client_id' => $client ? $client->id : null, // 🆕 Optionnel pour brouillon
                'user_id' => auth()->id(),
                'status' => $isDraft ? 'brouillon' : 'provisoire', // 🆕 STATUT FORCÉ
                'client_provides_sheets' => $validated['client_provides_sheets'] ?? false,
                'preparation_fee_id' => $validated['preparation_fee_id'] ?? null,
                // 'laser_cost_per_second' => SystemSetting::get('laser_cost_per_second', 10),
                'laser_cost_per_second' => $this->company ? $this->company->laser_cost_per_second : 10,
                // 'tva_rate' => SystemSetting::get('default_tva_rate', 18),
                'tva_rate' => $this->company ? $this->company->tva_rate : 18,
                // 'valid_until' => now()->addDays(SystemSetting::get('quote_validity_days', 30)),
                'valid_until' => now()->addDays($this->company ? $this->company->quote_validity_days : 30),
                'notes' => $validated['notes'] ?? null
            ];

            $quote = Quote::create($quoteData);
            
            logger()->info('Devis créé', [
                'quote_id' => $quote->id,
                'quote_number' => $quote->quote_number ?? 'N/A',
                'is_draft' => $isDraft
            ]);

            // === SUITE : LIGNES (avec gestion souple pour brouillons) ===
            $totalSheets = 0;
            $totalCutting = 0;
            $totalLaser = 0;
            $linesCreated = 0;

            logger()->info('Début création des lignes', [
                'lines_count' => count($validated['lines']),
                'is_draft' => $isDraft
            ]);

            foreach ($validated['lines'] as $lineIndex => $lineData) {
                // 🆕 GESTION SOUPLE POUR BROUILLON
                if ($isDraft) {
                    // Pour brouillon : permettre des lignes incomplètes
                    if (empty($lineData['material_id']) || empty($lineData['thickness_mm'])) {
                        logger()->info("Ligne {$lineIndex} incomplète en mode brouillon - ignorée");
                        continue;
                    }
                }
                
                logger()->info("Traitement ligne {$lineIndex}", [
                    'material_id' => $lineData['material_id'],
                    'thickness_mm' => $lineData['thickness_mm'],
                    'quantity' => $lineData['quantity']
                ]);
                
                // Récupération du matériau
                $material = Material::findOrFail($lineData['material_id']);
                
                // === CALCULS PRIX (avec fallback pour brouillon) ===
                $sheetPrice = 0;
                $sheetSubtotal = 0;
                $clientProvidesSheets = $validated['client_provides_sheets'] ?? false;
                
                if (!$clientProvidesSheets) {
                    $sheetPriceRecord = SheetPrice::where('material_id', $lineData['material_id'])
                        ->where('thickness_mm', $lineData['thickness_mm'])
                        ->where('active', true)
                        ->where('effective_from', '<=', now())
                        ->where(function($q) {
                            $q->whereNull('effective_until')->orWhere('effective_until', '>=', now());
                        })
                        ->first();
                    
                    if (!$sheetPriceRecord) {
                        if ($isDraft) {
                            // En mode brouillon : continuer avec prix 0
                            logger()->warning("Prix feuille manquant en mode brouillon", [
                                'material' => $material->name,
                                'thickness' => $lineData['thickness_mm']
                            ]);
                            $sheetPrice = 0;
                        } else {
                            // En mode normal : erreur
                            DB::rollBack();
                            return response()->json([
                                'success' => false,
                                'message' => "Prix feuille non trouvé pour {$material->name} {$lineData['thickness_mm']}mm",
                                'errors' => ['pricing' => ['Prix feuille manquant']],
                                'validation_failed' => true
                            ], 422);
                        }
                    } else {
                        $sheetPrice = $sheetPriceRecord->unit_price;
                    }
                    
                    $sheetSubtotal = $sheetPrice * $lineData['quantity'];
                }
                
                // === CALCUL FORFAIT DÉCOUPE (avec fallback) ===
                $cuttingFeeRecord = CuttingFee::where('material_id', $lineData['material_id'])
                    ->where('thickness_from', '<=', $lineData['thickness_mm'])
                    ->where('thickness_to', '>=', $lineData['thickness_mm'])
                    ->where('active', true)
                    ->where('effective_from', '<=', now())
                    ->where(function($q) {
                        $q->whereNull('effective_until')->orWhere('effective_until', '>=', now());
                    })
                    ->first();
                
                if (!$cuttingFeeRecord) {
                    if ($isDraft) {
                        // En mode brouillon : continuer avec forfait 0
                        logger()->warning("Forfait découpe manquant en mode brouillon", [
                            'material' => $material->name,
                            'thickness' => $lineData['thickness_mm']
                        ]);
                        $cuttingFee = 0;
                    } else {
                        // En mode normal : erreur
                        DB::rollBack();
                        return response()->json([
                            'success' => false,
                            'message' => "Forfait découpe non trouvé pour {$material->name} {$lineData['thickness_mm']}mm",
                            'errors' => ['pricing' => ['Forfait découpe manquant']],
                            'validation_failed' => true
                        ], 500);
                    }
                } else {
                    $cuttingFee = $cuttingFeeRecord->fee_amount;
                }
                
                $cuttingSubtotal = $cuttingFee * $lineData['quantity'];
                
                // === CALCUL COÛT LASER ===
                $laserTimePerSheet = $lineData['laser_time_per_sheet'] ?? 0;
                $laserCostPerSecond = $quoteData['laser_cost_per_second'];
                $laserSubtotal = $laserTimePerSheet * $laserCostPerSecond * $lineData['quantity'];
                
                // === TOTAL LIGNE ===
                $lineTotal = $sheetSubtotal + $cuttingSubtotal + $laserSubtotal;
                
                // === CRÉATION LIGNE EN BD ===
                $quoteLine = QuoteLine::create([
                    'quote_id' => $quote->id,
                    'material_id' => $lineData['material_id'],
                    'line_type' => $lineData['line_type'] ?? ($clientProvidesSheets ? 'cutting_only' : 'sheet_and_cutting'),
                    'thickness_mm' => $lineData['thickness_mm'],
                    'quantity' => $lineData['quantity'],
                    'sheet_unit_price' => $sheetPrice,
                    'cutting_fee' => $cuttingFee,
                    'laser_time_per_sheet' => $laserTimePerSheet,
                    'laser_cost_per_second' => $laserCostPerSecond,
                    'sheet_subtotal' => $sheetSubtotal,
                    'cutting_subtotal' => $cuttingSubtotal,
                    'laser_subtotal' => $laserSubtotal,
                    'line_total' => $lineTotal,
                    'include_sheet_price' => !$clientProvidesSheets,
                    'laser_time_confirmed' => $laserTimePerSheet > 0,
                    'sort_order' => $lineIndex + 1
                ]);
                
                // === GESTION FICHIER DXF ===
                if (isset($lineData['dxf_file']) && $lineData['dxf_file']) {
                    try {
                        $dxfFile = DxfFile::createFromUpload($lineData['dxf_file'], $quote);
                        $dxfFile->update(['quote_line_id' => $quoteLine->id]);
                        
                        logger()->info("Fichier DXF uploadé pour ligne {$quoteLine->id}", [
                            'dxf_file_id' => $dxfFile->id,
                            'filename' => $dxfFile->original_name
                        ]);
                    } catch (\Exception $dxfError) {
                        logger()->warning("Erreur upload DXF ligne {$quoteLine->id}", [
                            'error' => $dxfError->getMessage()
                        ]);
                    }
                }

                // === ACCUMULATION TOTAUX ===
                $totalSheets += $sheetSubtotal;
                $totalCutting += $cuttingSubtotal;
                $totalLaser += $laserSubtotal;
                $linesCreated++;
            }

            // === CALCULS TOTAUX FINAUX ===
            $preparationFeeAmount = 0;
            if ($quote->preparation_fee_id) {
                $prepFee = PreparationFee::find($quote->preparation_fee_id);
                $preparationFeeAmount = $prepFee ? $prepFee->fee_amount : 0;
            }
            
            $totalHT = $totalSheets + $totalCutting + $totalLaser + $preparationFeeAmount;
            $tvaAmount = $totalHT * ($quote->tva_rate / 100);
            $totalTTC = $totalHT + $tvaAmount;
            
            // 🆕 STATUT FINAL
            if ($isDraft) {
                $finalStatus = 'brouillon'; // Forcer brouillon
            } else {
                $finalStatus = $this->calculateQuoteStatus($quote, $validated['lines'], false);
            }

            // === MISE À JOUR DEVIS AVEC TOTAUX ===
            $quote->update([
                'subtotal_sheets' => $totalSheets,
                'subtotal_cutting' => $totalCutting, 
                'subtotal_laser' => $totalLaser,
                'preparation_fee_amount' => $preparationFeeAmount,
                'total_ht' => $totalHT,
                'tva_amount' => $tvaAmount,
                'total_ttc' => $totalTTC,
                'status' => $finalStatus
            ]);

            // === HISTORIQUE ===
            if (!$isDraft && method_exists($quote, 'logHistory')) {
                $quote->logHistory('created', [], $quote->fresh()->toArray());
            }
            
            // Invalider caches
            Cache::forget('quote_stats');
            
            // === COMMIT TRANSACTION ===
            DB::commit();
            
            // 🆕 NOTIFICATION ADAPTÉE
            if (!$isDraft) {
                NotificationService::notifyQuoteCreated($quote, auth()->user());
            }
            
            logger()->info('=== DEVIS CRÉÉ AVEC SUCCÈS ===', [
                'quote_id' => $quote->id,
                'quote_number' => $quote->quote_number,
                'client_id' => $client ? $client->id : null,
                'total_ttc' => $quote->total_ttc,
                'lines_created' => $linesCreated,
                'client_was_created' => $clientWasCreated,
                'is_draft' => $isDraft,
                'final_status' => $finalStatus
            ]);

            // === RÉPONSE ADAPTÉE ===
            if ($isDraft) {
                $message = "Brouillon {$quote->quote_number} sauvegardé avec succès";
                if ($clientWasCreated) {
                    $clientName = $client->company_name ?? $client->name;
                    $message .= ". Client '{$clientName}' créé automatiquement";
                }
                $message .= ".";
            } else {
                $message = "Devis {$quote->quote_number} créé avec succès";
                if ($clientWasCreated) {
                    $clientName = $client->company_name ?? $client->name;
                    $message .= ". Client '{$clientName}' créé automatiquement";
                }
                $message .= ".";
            }
            
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'quote' => [
                        'id' => $quote->id,
                        'quote_number' => $quote->quote_number,
                        'total_ttc' => $quote->total_ttc,
                        'status' => $quote->status
                    ],
                    'client' => $client ? [
                        'id' => $client->id,
                        'name' => $client->name,
                        'was_created' => $clientWasCreated
                    ] : null,
                    'redirect' => $isDraft ? 
                        route('quotes.edit', $quote) : 
                        route('quotes.show', $quote)
                ], 201);
            }

            return redirect()
                ->route($isDraft ? 'quotes.edit' : 'quotes.show', $quote)
                ->with('success', $message);

        } catch (\Exception $e) {
            DB::rollBack();
            
            logger()->error('=== ERREUR CRÉATION DEVIS ===', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'user_id' => auth()->id(),
                'is_draft' => $isDraft ?? false,
                'input_data' => $inputData ?? null
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $isDraft ? 
                        'Erreur lors de la sauvegarde du brouillon. Veuillez réessayer.' :
                        'Erreur lors de la création du devis. Veuillez réessayer.',
                    'errors' => ['system' => ['Erreur système']],
                    'debug' => app()->environment('local') ? [
                        'error' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine()
                    ] : null
                ], 500);
            }

            return back()
                ->withInput()
                ->with('error', 'Erreur lors de la création du devis: ' . $e->getMessage());
        }
    }


    /**
     * 🆕 NOUVELLE MÉTHODE - Normalise les champs booléens depuis FormData
     */
    private function formatValidationErrors($errors): string
    {
        $messages = [];
        
        foreach ($errors->all() as $error) {
            if (str_contains($error, 'validation.boolean')) {
                $messages[] = "Un champ obligatoire n'est pas correctement renseigné.";
            } elseif (str_contains($error, 'validation.required')) {
                $messages[] = "Des champs obligatoires sont manquants.";
            } elseif (str_contains($error, 'validation.numeric')) {
                $messages[] = "Un champ numérique contient une valeur invalide.";
            } else {
                $messages[] = $error;
            }
        }
        
        return implode(' ', array_unique($messages));
    }


    /**
     * 🆕 NOUVELLE MÉTHODE - Normalise les champs booléens depuis FormData pour l'édition
     */
    private function normalizeBooleanFieldsForUpdate(array $data): array
    {
        // Normaliser client_provides_sheets
        if (isset($data['client_provides_sheets'])) {
            $data['client_provides_sheets'] = in_array($data['client_provides_sheets'], ['1', 'true', true, 1], true);
        }
        
        // Normaliser is_draft
        if (isset($data['is_draft'])) {
            $data['is_draft'] = in_array($data['is_draft'], ['1', 'true', true, 1], true);
        }
        
        // Normaliser include_sheet_price pour chaque ligne
        if (isset($data['lines']) && is_array($data['lines'])) {
            foreach ($data['lines'] as $index => $line) {
                if (isset($line['include_sheet_price'])) {
                    $data['lines'][$index]['include_sheet_price'] = in_array($line['include_sheet_price'], ['1', 'true', true, 1], true);
                }
                if (isset($line['delete_existing_dxf'])) {
                    $data['lines'][$index]['delete_existing_dxf'] = in_array($line['delete_existing_dxf'], ['1', 'true', true, 1], true);
                }
                if (isset($line['replace_existing_dxf'])) {
                    $data['lines'][$index]['replace_existing_dxf'] = in_array($line['replace_existing_dxf'], ['1', 'true', true, 1], true);
                }
            }
        }
        
        return $data;
    }


    /**
     * 🆕 NOUVELLE MÉTHODE - Normalise les champs booléens depuis FormData
     */
    private function normalizeBooleanFields(array $data): array
    {
        // Normaliser client_provides_sheets
        if (isset($data['client_provides_sheets'])) {
            $data['client_provides_sheets'] = in_array($data['client_provides_sheets'], ['1', 'true', true, 1], true);
        }
        
        // Normaliser include_sheet_price pour chaque ligne
        if (isset($data['lines']) && is_array($data['lines'])) {
            foreach ($data['lines'] as $index => $line) {
                if (isset($line['include_sheet_price'])) {
                    $data['lines'][$index]['include_sheet_price'] = in_array($line['include_sheet_price'], ['1', 'true', true, 1], true);
                }
            }
        }
        
        return $data;
    }


    /**
     * 🆕 NOUVELLE MÉTHODE - Calcule le statut du devis selon la complétude DXF/Laser
     */
   /**
     * 🆕 MÉTHODE CORRIGÉE - Calcule le statut du devis selon la complétude DXF/Laser
     */
    

    /**
     * Calcule le statut du devis selon la complétude DXF/Laser
     * 3 statuts possibles : provisoire, en_cours, definitif
     */
    private function calculateQuoteStatus(Quote $quote, array $lines, bool $isUpdate = false): string
    {
        $hasGlobalDxf = $quote->dxfFiles()->global()->exists();
        $allLinesHaveDxf = true;
        $allLinesHaveLaserTime = true;
        $atLeastOneDxf = false;
        $atLeastOneLaserTime = false;
        
        foreach ($lines as $lineData) {
            $lineHasDxf = false;
            $lineHasLaserTime = false;
            
            if ($isUpdate) {
                // MODE MODIFICATION : Vérifier nouveau fichier OU fichier existant
                $newDxfFile = isset($lineData['dxf_file']) && $lineData['dxf_file'];
                $existingDxfFile = false;
                
                if (isset($lineData['id']) && $lineData['id']) {
                    $existingQuoteLine = QuoteLine::find($lineData['id']);
                    $existingDxfFile = $existingQuoteLine && $existingQuoteLine->dxfFile !== null;
                }
                
                $lineHasDxf = $newDxfFile || $existingDxfFile;
            } else {
                // MODE CRÉATION : Seulement nouveau fichier
                $lineHasDxf = isset($lineData['dxf_file']) && $lineData['dxf_file'];
            }
            
            // Temps laser (même logique pour création et modification)
            $lineHasLaserTime = isset($lineData['laser_time_per_sheet']) && 
                                $lineData['laser_time_per_sheet'] > 0;
            
            // Accumulation des états
            if ($lineHasDxf) {
                $atLeastOneDxf = true;
            } else {
                $allLinesHaveDxf = false;
            }
            
            if ($lineHasLaserTime) {
                $atLeastOneLaserTime = true;
            } else {
                $allLinesHaveLaserTime = false;
            }
        }
        
        // === LOGIQUE SIMPLIFIÉE À 3 NIVEAUX ===
        
        // 1. DÉFINITIF : Tous les DXF ET tous les temps laser
        $hasDxfComplete = $hasGlobalDxf || $allLinesHaveDxf;
        
        if ($hasDxfComplete && $allLinesHaveLaserTime) {
            return 'definitif';
        }
        
        // 2. EN_COURS : Au moins un DXF OU au moins un temps laser
        $hasAtLeastOneDxf = $hasGlobalDxf || $atLeastOneDxf;
        
        if ($hasAtLeastOneDxf || $atLeastOneLaserTime) {
            return 'en_cours';
        }
        
        // 3. PROVISOIRE : Rien du tout
        return 'provisoire';
    }

    /**
     * Display the specified quote.
     */
    public function show(Quote $quote): View
    {
        // dd('ma vue show');
        $quote->load([
            'client',
            'user', 
            'preparationFee',
            'lines.material',
            'dxfFiles' => function ($query) {
                $query->orderBy('uploaded_at', 'desc');
            },
            'histories' => function ($query) {
                $query->with('user')->orderBy('created_at', 'desc')->limit(10);
            }
        ]);

        // Vérifications et alertes
        $alerts = $this->getQuoteAlerts($quote);

        return view('quotes.show', compact('quote', 'alerts'));
    }

    /**
     * Show the form for editing the specified quote.
     */
    // public function edit(Quote $quote)
    // {
    //     // if (!$quote->is_editable) {
    //     //     return redirect()->route('quotes.show', $quote)->with('error', 'Ce devis ne peut plus être modifié.');
    //     // }

    //     // === CHARGEMENT DES RELATIONS PRINCIPALES ===
    //     $quote->load([
    //         'client', 
    //         'lines' => function($query) {
    //             $query->with(['material:id,name,slug,color_code', 'dxfFile:id,quote_line_id,original_name,file_path,file_size,uploaded_at'])
    //                 ->orderBy('sort_order');
    //         },
    //         'preparationFee'
    //     ]);
        
    //     // === CHARGEMENT DES DONNÉES DE RÉFÉRENCE ===
    //     $materials = Material::where('active', true)
    //         ->orderBy('sort_order', 'asc')
    //         ->select('id', 'name', 'slug', 'color_code')
    //         ->get();

    //     $preparationFees = PreparationFee::where('active', true)
    //         ->where('effective_from', '<=', now())
    //         ->where(function($q) {
    //             $q->whereNull('effective_until')->orWhere('effective_until', '>=', now());
    //         })
    //         ->orderBy('sort_order', 'asc')
    //         ->select('id', 'level', 'display_name', 'description', 'fee_amount')
    //         ->get();

    //     // === 🆕 CHARGEMENT DES DONNÉES DE TARIFICATION ===
    //     // try {
    //     //     // // Prix des feuilles par matériau et épaisseur
    //     //     // $sheetPrices = SheetPrice::with('material:id,name')
    //     //     //     ->where('active', true)
    //     //     //     ->where('effective_from', '<=', now())
    //     //     //     ->where(function($q) {
    //     //     //         $q->whereNull('effective_until')->orWhere('effective_until', '>=', now());
    //     //     //     })
    //     //     //     ->get()
    //     //     //     ->groupBy('material_id')
    //     //     //     ->map(function ($prices) {
    //     //     //         return $prices->keyBy('thickness_mm')
    //     //     //             ->map(function ($price) {
    //     //     //                 return $price->unit_price;
    //     //     //             });
    //     //     //     });

    //     //     // // Forfaits de découpe par matériau et épaisseur - LOGIQUE AMÉLIORÉE
    //     //     // $cuttingFees = CuttingFee::with('material:id,name')
    //     //     //     ->where('active', true)
    //     //     //     ->where('effective_from', '<=', now())
    //     //     //     ->where(function($q) {
    //     //     //         $q->whereNull('effective_until')->orWhere('effective_until', '>=', now());
    //     //     //     })
    //     //     //     ->get()
    //     //     //     ->groupBy('material_id')
    //     //     //     ->map(function ($fees) {
    //     //     //         $result = [];
            
    //     //     //         // AMÉLIORATION : Récupérer toutes les épaisseurs disponibles pour ce matériau
    //     //     //         $materialId = $fees->first()->material_id;
    //     //     //         $availableThicknesses = SheetPrice::where('material_id', $materialId)
    //     //     //             ->where('active', true)
    //     //     //             ->pluck('thickness_mm')
    //     //     //             ->unique()
    //     //     //             ->sort();
                    
    //     //     //         // Pour chaque épaisseur disponible, trouver le bon forfait
    //     //     //         foreach ($availableThicknesses as $thickness) {
    //     //     //             $applicableFee = $fees->first(function ($fee) use ($thickness) {
    //     //     //                 return $thickness >= $fee->thickness_from && $thickness <= $fee->thickness_to;
    //     //     //             });
                        
    //     //     //             if ($applicableFee) {
    //     //     //                 $result[strval($thickness)] = $applicableFee->fee_amount;
    //     //     //             }
    //     //     //         }
                    
    //     //     //         return $result;
    //     //     // });

    //     //     // $availableThicknesses = SheetPrice::where('active', true)
    //     //     //     ->select('material_id', 'thickness_mm')
    //     //     //     ->distinct()
    //     //     //     ->get()
    //     //     //     ->groupBy('material_id')
    //     //     //     ->map(function ($thicknesses) {
    //     //     //         return $thicknesses->pluck('thickness_mm')
    //     //     //             ->map(function($thickness) {
    //     //     //                 return strval($thickness); // Conversion en string pour cohérence
    //     //     //             })
    //     //     //             ->sort()
    //     //     //             ->values();
    //     //     // });





                        









    //     // } catch (\Exception $e) {
    //     //     logger()->error('Erreur chargement données tarification pour édition', [
    //     //         'quote_id' => $quote->id,
    //     //         'error' => $e->getMessage()
    //     //     ]);
            
    //     //     // Fallback avec données vides - l'API sera utilisée en secours
    //     //     $sheetPrices = collect();
    //     //     $cuttingFees = collect();
    //     //     $availableThicknesses = collect();
    //     // }



    //     // === 🆕 CHARGEMENT DES DONNÉES DE TARIFICATION AVEC NOUVEAU FORMAT ===
    //     try {
    //         // Prix des feuilles par matériau et épaisseur AVEC TAILLES
    //         $sheetPrices = SheetPrice::with(['material:id,name', 'sheetSize'])
    //             ->where('active', true)
    //             ->where('effective_from', '<=', now())
    //             ->where(function($q) {
    //                 $q->whereNull('effective_until')->orWhere('effective_until', '>=', now());
    //             })
    //             ->get()
    //             ->groupBy('material_id')
    //             ->map(function ($prices) {
    //                 return $prices->keyBy('thickness_mm')
    //                     ->map(function ($price) {
    //                         return [
    //                             'unit_price' => $price->unit_price,
    //                             'size_designation' => $price->sheetSize->designation,
    //                             'display_text' => "Ép: {$price->thickness_mm}mm - {$price->sheetSize->designation} - " . number_format($price->unit_price, 0, ',', ' ') . ' FCFA'
    //                         ];
    //                     });
    //             });

    //         // Forfaits de découpe par matériau et épaisseur - LOGIQUE AMÉLIORÉE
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
                    
    //                 // Récupérer toutes les épaisseurs disponibles pour ce matériau
    //                 $materialId = $fees->first()->material_id;
    //                 $availableThicknesses = SheetPrice::where('material_id', $materialId)
    //                     ->where('active', true)
    //                     ->pluck('thickness_mm')
    //                     ->unique()
    //                     ->sort();
                    
    //                 // Pour chaque épaisseur disponible, trouver le bon forfait
    //                 foreach ($availableThicknesses as $thickness) {
    //                     $applicableFee = $fees->first(function ($fee) use ($thickness) {
    //                         return $thickness >= $fee->thickness_from && $thickness <= $fee->thickness_to;
    //                     });
                        
    //                     if ($applicableFee) {
    //                         $result[strval($thickness)] = $applicableFee->fee_amount;
    //                     }
    //                 }
                    
    //                 return $result;
    //             });

    //         // 🚀 ÉPAISSEURS AVEC TAILLES DE FEUILLES
    //         $availableThicknesses = SheetPrice::with('sheetSize')
    //             ->where('active', true)
    //             ->where('effective_from', '<=', now())
    //             ->where(function($q) {
    //                 $q->whereNull('effective_until')->orWhere('effective_until', '>=', now());
    //             })
    //             ->select('material_id', 'thickness_mm', 'size_id')
    //             ->get()
    //             ->groupBy('material_id')
    //             ->map(function ($thicknesses) {
    //                 return $thicknesses->map(function ($thickness) {
    //                     return [
    //                         'value' => strval($thickness->thickness_mm), // Conversion string pour cohérence
    //                         'label' => $thickness->thickness_mm . ' - ' . $thickness->sheetSize->designation,
    //                         'designation' => $thickness->sheetSize->designation
    //                     ];
    //                 })->sortBy('value')->values();
    //             });

    //     } catch (\Exception $e) {
    //         logger()->error('Erreur chargement données tarification pour édition', [
    //             'quote_id' => $quote->id,
    //             'error' => $e->getMessage()
    //         ]);
            
    //         // Fallback avec données vides - l'API sera utilisée en secours
    //         $sheetPrices = collect();
    //         $cuttingFees = collect();
    //         $availableThicknesses = collect();
    //     }


    //     // === 🆕 PRÉPARATION DES DONNÉES DXF POUR LE FRONTEND ===


    //     // $quoteLinesWithDxf = $quote->lines->map(function ($line) {
    //     //     return [
    //     //         'id' => $line->id,
    //     //         'material_id' => (string)$line->material_id,
    //     //         'thickness_mm' => (string)$line->thickness_mm,
    //     //         'quantity' => $line->quantity,
    //     //         'line_type' => $line->line_type,
    //     //         'sheet_unit_price' => $line->sheet_unit_price,
    //     //         'cutting_fee' => $line->cutting_fee,
    //     //         'laser_time_per_sheet' => $line->laser_time_per_sheet,
    //     //         'laser_cost_per_second' => $line->laser_cost_per_second,
    //     //         'sheet_subtotal' => $line->sheet_subtotal,
    //     //         'cutting_subtotal' => $line->cutting_subtotal,
    //     //         'laser_subtotal' => $line->laser_subtotal,
    //     //         'line_total' => $line->line_total,
    //     //         'include_sheet_price' => $line->include_sheet_price,
    //     //         'sort_order' => $line->sort_order,
                
    //     //         // === 🎯 DONNÉES DXF POUR LE FRONTEND ===
    //     //         'existing_dxf_file' => $line->dxfFile ? [
    //     //             'id' => $line->dxfFile->id,
    //     //             'original_name' => $line->dxfFile->original_name,
    //     //             'file_size' => $line->dxfFile->file_size,
    //     //             'uploaded_at' => $line->dxfFile->uploaded_at->format('d/m/Y H:i'),
    //     //             'download_url' => route('dxf-files.download', $line->dxfFile),
    //     //             'can_delete' => true // Permissions à adapter selon les besoins
    //     //         ] : null,
                
    //     //         // Flags utiles pour le frontend
    //     //         'has_dxf_file' => $line->dxfFile !== null,
    //     //         'laser_time_confirmed' => $line->laser_time_confirmed,
                
    //     //         // 🆕 AJOUT - Données pour JavaScript
    //     //         'dxf_file' => null, // Pour les nouveaux uploads
    //     //         'dxf_filename' => $line->dxfFile ? $line->dxfFile->original_name : ''
    //     //     ];
    //     // });

    //     // === 🆕 PRÉPARATION DES DONNÉES DXF POUR LE FRONTEND AMÉLIORÉE ===
    //     $quoteLinesWithDxf = $quote->lines->map(function ($line) {
    //         return [
    //             'id' => $line->id,
    //             'material_id' => strval($line->material_id), // String pour les <select>
    //             'thickness_mm' => strval($line->thickness_mm), // String pour les <select>
    //             'quantity' => $line->quantity,
    //             'line_type' => $line->line_type,
    //             'sheet_unit_price' => $line->sheet_unit_price,
    //             'cutting_fee' => $line->cutting_fee,
    //             'laser_time_per_sheet' => $line->laser_time_per_sheet,
    //             'laser_cost_per_second' => $line->laser_cost_per_second,
    //             'sheet_subtotal' => $line->sheet_subtotal,
    //             'cutting_subtotal' => $line->cutting_subtotal,
    //             'laser_subtotal' => $line->laser_subtotal,
    //             'line_total' => $line->line_total,
    //             'include_sheet_price' => $line->include_sheet_price,
    //             'sort_order' => $line->sort_order,
                
    //             // === 🎯 DONNÉES DXF AMÉLIORÉES ===
    //             'existing_dxf_file' => $line->dxfFile ? [
    //                 'id' => $line->dxfFile->id,
    //                 'original_name' => $line->dxfFile->original_name,
    //                 'file_size' => $line->dxfFile->file_size,
    //                 'file_size_human' => $line->dxfFile->file_size_human ?? number_format($line->dxfFile->file_size / 1024, 1) . ' KB',
    //                 'uploaded_at' => $line->dxfFile->uploaded_at->format('d/m/Y H:i'),
    //                 'download_url' => route('dxf-files.download', $line->dxfFile),
    //                 'can_delete' => true,
    //                 'can_replace' => true
    //             ] : null,
                
    //             // Flags utiles pour le frontend
    //             'has_dxf_file' => $line->dxfFile !== null,
    //             'laser_time_confirmed' => $line->laser_time_confirmed,
                
    //             // 🆕 AJOUT - Données pour JavaScript
    //             'dxf_file' => null, // Pour les nouveaux uploads
    //             'dxf_filename' => $line->dxfFile ? $line->dxfFile->original_name : '',
                
    //             // 🆕 FLAGS POUR GESTION DES MODIFICATIONS
    //             'delete_existing_dxf' => false,
    //             'replace_existing_dxf' => false
    //         ];
    //     });

    //     // === PARAMÈTRES SYSTÈME ===
    //     $defaults = [
    //         'tva_rate' => SystemSetting::get('default_tva_rate', 18),
    //         'laser_cost_per_second' => SystemSetting::get('laser_cost_per_second', 10),
    //         'validity_days' => SystemSetting::get('quote_validity_days', 30),
    //         'quote_prefix' => SystemSetting::get('quote_number_prefix', 'DV'),
    //         'max_dxf_file_size' => 10 * 1024 * 1024, // 10MB en bytes
    //         'allowed_dxf_extensions' => ['dxf']
    //     ];

    //     // === STATISTIQUES POUR INFO (optionnel) ===
    //     $stats = [
    //         'original_total_ttc' => $quote->total_ttc,
    //         'original_lines_count' => $quote->lines->count(),
    //         'lines_with_dxf' => $quote->lines->filter(fn($line) => $line->dxfFile !== null)->count(),
    //         'total_laser_time' => $quote->lines->sum('laser_time_per_sheet'),
    //         'client_mode' => $quote->client_provides_sheets ? 'client_fournit' : 'dym_fournit'
    //     ];

    //     // === LOG POUR DEBUG ===
    //     logger()->info('Chargement formulaire édition devis', [
    //         'quote_id' => $quote->id,
    //         'quote_number' => $quote->quote_number,
    //         'lines_count' => $quote->lines->count(),
    //         'lines_with_dxf' => $stats['lines_with_dxf'],
    //         'user_id' => auth()->id()
    //     ]);

    //     return view('quotes.edit', compact(
    //     'quote',
    //     'materials',
    //     'preparationFees',
    //     'sheetPrices',
    //     'cuttingFees',
    //     'availableThicknesses',
    //     'quoteLinesWithDxf',     // 🆕 Variable avec DXF pour JavaScript
    //     'defaults',
    //     'stats'
    //     ));
    // }

    public function edit(Quote $quote)
    {
        // === CHARGEMENT DES RELATIONS PRINCIPALES ===
        $quote->load([
            'client', 
            'lines' => function($query) {
                $query->with(['material:id,name,slug,color_code', 'dxfFile:id,quote_line_id,original_name,file_path,file_size,uploaded_at'])
                    ->orderBy('sort_order');
            },
            'preparationFee'
        ]);
        
        // === CHARGEMENT DES DONNÉES DE RÉFÉRENCE ===
        $materials = Material::where('active', true)
            ->orderBy('sort_order', 'asc')
            ->select('id', 'name', 'slug', 'color_code')
            ->get();

        $preparationFees = PreparationFee::where('active', true)
            ->where('effective_from', '<=', now())
            ->where(function($q) {
                $q->whereNull('effective_until')->orWhere('effective_until', '>=', now());
            })
            ->orderBy('sort_order', 'asc')
            ->select('id', 'level', 'display_name', 'description', 'fee_amount')
            ->get();

        // === 🆕 CHARGEMENT DES DONNÉES DE TARIFICATION AVEC NOUVEAU FORMAT ===
        try {
            // Prix des feuilles par matériau et épaisseur AVEC TAILLES
            $sheetPrices = SheetPrice::with(['material:id,name', 'sheetSize'])
                ->where('active', true)
                ->where('effective_from', '<=', now())
                ->where(function($q) {
                    $q->whereNull('effective_until')->orWhere('effective_until', '>=', now());
                })
                ->get()
                ->groupBy('material_id')
                ->map(function ($prices) {
                    return $prices->keyBy('thickness_mm')
                        ->map(function ($price) {
                            return [
                                'unit_price' => $price->unit_price,
                                'size_designation' => $price->sheetSize->designation,
                                'display_text' => "Ép: {$price->thickness_mm}mm - {$price->sheetSize->designation} - " . number_format($price->unit_price, 0, ',', ' ') . ' FCFA'
                            ];
                        });
                });

            // Forfaits de découpe par matériau et épaisseur - LOGIQUE AMÉLIORÉE
            $cuttingFees = CuttingFee::with('material:id,name')
                ->where('active', true)
                ->where('effective_from', '<=', now())
                ->where(function($q) {
                    $q->whereNull('effective_until')->orWhere('effective_until', '>=', now());
                })
                ->get()
                ->groupBy('material_id')
                ->map(function ($fees) {
                    $result = [];
                    
                    // Récupérer toutes les épaisseurs disponibles pour ce matériau
                    $materialId = $fees->first()->material_id;
                    $availableThicknesses = SheetPrice::where('material_id', $materialId)
                        ->where('active', true)
                        ->pluck('thickness_mm')
                        ->unique()
                        ->sort();
                    
                    // Pour chaque épaisseur disponible, trouver le bon forfait
                    foreach ($availableThicknesses as $thickness) {
                        $applicableFee = $fees->first(function ($fee) use ($thickness) {
                            return $thickness >= $fee->thickness_from && $thickness <= $fee->thickness_to;
                        });
                        
                        if ($applicableFee) {
                            $result[strval($thickness)] = $applicableFee->fee_amount;
                        }
                    }
                    
                    return $result;
                });

            // 🚀 ÉPAISSEURS AVEC TAILLES DE FEUILLES
            $availableThicknesses = SheetPrice::with('sheetSize')
                ->where('active', true)
                ->where('effective_from', '<=', now())
                ->where(function($q) {
                    $q->whereNull('effective_until')->orWhere('effective_until', '>=', now());
                })
                ->select('material_id', 'thickness_mm', 'size_id')
                ->get()
                ->groupBy('material_id')
                ->map(function ($thicknesses) {
                    return $thicknesses->map(function ($thickness) {
                        return [
                            'value' => strval($thickness->thickness_mm), // Conversion string pour cohérence
                            'label' => $thickness->thickness_mm . ' - ' . $thickness->sheetSize->designation,
                            'designation' => $thickness->sheetSize->designation
                        ];
                    })->sortBy('value')->values();
                });

        } catch (\Exception $e) {
            logger()->error('Erreur chargement données tarification pour édition', [
                'quote_id' => $quote->id,
                'error' => $e->getMessage()
            ]);
            
            // Fallback avec données vides - l'API sera utilisée en secours
            $sheetPrices = collect();
            $cuttingFees = collect();
            $availableThicknesses = collect();
        }

        // === 🆕 PRÉPARATION DES DONNÉES DXF POUR LE FRONTEND AMÉLIORÉE ===
        $quoteLinesWithDxf = $quote->lines->map(function ($line) {
            return [
                'id' => $line->id,
                // 'material_id' => strval($line->material_id), // String pour les <select>
                // 'thickness_mm' => strval($line->thickness_mm), // String pour les <select>

                'material_id' => $line->material_id, // ← ENLEVER strval()
                'thickness_mm' => $line->thickness_mm, // ← ENLEVER strval()

                
                'quantity' => $line->quantity,
                'line_type' => $line->line_type,
                'sheet_unit_price' => $line->sheet_unit_price,
                'cutting_fee' => $line->cutting_fee,
                'laser_time_per_sheet' => $line->laser_time_per_sheet,
                'laser_cost_per_second' => $line->laser_cost_per_second,
                'sheet_subtotal' => $line->sheet_subtotal,
                'cutting_subtotal' => $line->cutting_subtotal,
                'laser_subtotal' => $line->laser_subtotal,
                'line_total' => $line->line_total,
                'include_sheet_price' => $line->include_sheet_price,
                'sort_order' => $line->sort_order,
                
                // === 🎯 DONNÉES DXF AMÉLIORÉES ===
                'existing_dxf_file' => $line->dxfFile ? [
                    'id' => $line->dxfFile->id,
                    'original_name' => $line->dxfFile->original_name,
                    'file_size' => $line->dxfFile->file_size,
                    'file_size_human' => $line->dxfFile->file_size_human ?? number_format($line->dxfFile->file_size / 1024, 1) . ' KB',
                    'uploaded_at' => $line->dxfFile->uploaded_at->format('d/m/Y H:i'),
                    'download_url' => route('dxf-files.download', $line->dxfFile),
                    'can_delete' => true,
                    'can_replace' => true
                ] : null,
                
                // Flags utiles pour le frontend
                'has_dxf_file' => $line->dxfFile !== null,
                'laser_time_confirmed' => $line->laser_time_confirmed,
                
                // 🆕 AJOUT - Données pour JavaScript
                'dxf_file' => null, // Pour les nouveaux uploads
                'dxf_filename' => $line->dxfFile ? $line->dxfFile->original_name : '',
                
                // 🆕 FLAGS POUR GESTION DES MODIFICATIONS
                'delete_existing_dxf' => false,
                'replace_existing_dxf' => false
            ];
        });

        // === PARAMÈTRES SYSTÈME ===
        
        $defaults = [
            'tva_rate' => $this->company ? $this->company->tva_rate : 18,
            'laser_cost_per_second' => $this->company ? $this->company->laser_cost_per_second : 10,
            'validity_days' => $this->company ? $this->company->quote_validity_days : 30,
            // 'quote_prefix' => SystemSetting::get('quote_number_prefix', 'DV'),
            'quote_prefix' => $this->company ? $this->company->quote_number_prefix : 'DV',
            'max_dxf_file_size' => 10 * 1024 * 1024, // 10MB en bytes
            'allowed_dxf_extensions' => ['dxf']
        ];

        // === STATISTIQUES POUR INFO (optionnel) ===
        $stats = [
            'original_total_ttc' => $quote->total_ttc,
            'original_lines_count' => $quote->lines->count(),
            'lines_with_dxf' => $quote->lines->filter(fn($line) => $line->dxfFile !== null)->count(),
            'total_laser_time' => $quote->lines->sum('laser_time_per_sheet'),
            'client_mode' => $quote->client_provides_sheets ? 'client_fournit' : 'dym_fournit'
        ];

        // === LOG POUR DEBUG ===
        logger()->info('Chargement formulaire édition devis', [
            'quote_id' => $quote->id,
            'quote_number' => $quote->quote_number,
            'lines_count' => $quote->lines->count(),
            'lines_with_dxf' => $stats['lines_with_dxf'],
            'user_id' => auth()->id()
        ]);

        return view('quotes.edit', compact(
            'quote',
            'materials',
            'preparationFees',
            'sheetPrices',           // 🆕 Pour le frontend avec nouveau format
            'cuttingFees',           // 🆕 Pour le frontend amélioré
            'availableThicknesses',  // 🆕 Pour le frontend avec tailles
            'quoteLinesWithDxf',     // 🆕 Variable avec DXF pour JavaScript
            'defaults',
            'stats'
        ));
    }














    
    public function update(Request $request, Quote $quote): RedirectResponse|JsonResponse
    {
        // === VÉRIFICATION ÉDITABLE ===
        // if (!$quote->is_editable) {
        //     if ($request->wantsJson()) {
        //         return response()->json([
        //             'success' => false,
        //             'message' => 'Ce devis ne peut plus être modifié.',
        //             'errors' => ['quote' => ['Devis non modifiable']]
        //         ], 422);
        //     }
            
        //     return back()->with('error', 'Ce devis ne peut plus être modifié.');
        // }

        $isDraft = $request->boolean('is_draft', false);


        // === DEBUG INITIAL ===
        logger()->info('=== DÉBUT MODIFICATION DEVIS ===', [
            'quote_id' => $quote->id,
            'quote_number' => $quote->quote_number,
            'content_type' => $request->header('Content-Type'),
            'method' => $request->method(),
            'all_data' => $request->all(),
            'json_data' => $request->isJson() ? $request->json()->all() : null
        ]);

        // === RÉCUPÉRATION DES DONNÉES (JSON ou FORM) ===
        $inputData = $request->isJson() ? $request->json()->all() : $request->all();

        // Normalisation des booléens
        // $inputData = $this->normalizeBooleanFields($inputData);
        $inputData = $this->normalizeBooleanFieldsForUpdate($inputData);

        // === VALIDATION MANUELLE POUR JSON ===
        $validator = Validator::make($inputData, [
            'client_provides_sheets' => 'required|boolean',
            'preparation_fee_id' => 'nullable|exists:preparation_fees,id',
            'notes' => 'nullable|string|max:1000',
            'client_notes' => 'nullable|string|max:1000',
            'tva_rate' => 'nullable|numeric|min:0|max:100',
            'discount_rate' => 'nullable|numeric|min:0|max:100',
            'valid_until' => 'nullable|date|after:today',
            
            // Lignes de devis (obligatoires pour modification complète)
            'lines' => 'required|array|min:1',
            'lines.*.id' => 'nullable|exists:quote_lines,id', // ID pour lignes existantes
            'lines.*.material_id' => 'required|exists:materials,id',
            'lines.*.thickness_mm' => 'required|numeric|min:0.1|max:50',
            'lines.*.quantity' => 'required|integer|min:1|max:1000',
            'lines.*.line_type' => 'required|in:sheet_and_cutting,cutting_only',
            'lines.*.sheet_unit_price' => 'nullable|numeric|min:0',
            'lines.*.cutting_fee' => 'nullable|numeric|min:0',
            'lines.*.laser_time_per_sheet' => 'nullable|numeric|min:0',
            'lines.*.include_sheet_price' => 'required|boolean',
            
            // 🆕 AJOUT MANQUANT - Validation fichier DXF
            'lines.*.dxf_file' => 'nullable|file|extensions:dxf|max:10240',
        ]);

        // === GESTION DES ERREURS DE VALIDATION ===
        if ($validator->fails()) {
            logger()->warning('Validation échouée pour modification', [
                'quote_id' => $quote->id,
                'errors' => $validator->errors()->toArray(),
                'input_data' => $inputData
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Données invalides.',
                    'errors' => $validator->errors()
                ], 422);
            }

            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        // === VALIDATION COHÉRENCE MODE FEUILLES ===
        $clientProvidesSheets = $validated['client_provides_sheets'];
        
        foreach ($validated['lines'] as $index => $line) {
            $expectedLineType = $clientProvidesSheets ? 'cutting_only' : 'sheet_and_cutting';
            $expectedIncludeSheet = !$clientProvidesSheets;
            
            if ($line['line_type'] !== $expectedLineType) {
                return response()->json([
                    'success' => false,
                    'message' => "Ligne " . ($index + 1) . ": Type de ligne incohérent avec le mode feuilles.",
                    'errors' => ["lines.{$index}.line_type" => ['Type de ligne invalide']]
                ], 422);
            }
            
            if ($line['include_sheet_price'] !== $expectedIncludeSheet) {
                return response()->json([
                    'success' => false,
                    'message' => "Ligne " . ($index + 1) . ": Prix feuille incohérent avec le mode feuilles.",
                    'errors' => ["lines.{$index}.include_sheet_price" => ['Prix feuille invalide']]
                ], 422);
            }
        }

        try {
            DB::beginTransaction();

            
            $currentLaserCost = $this->company ? $this->company->laser_cost_per_second : 10;
            $currentTvaRate = $this->company ? $this->company->tva_rate : 18;

            
            // === SAUVEGARDE ÉTAT ORIGINAL ===
            $originalQuote = $quote->toArray();
            $originalLines = $quote->lines->toArray();
            
            logger()->info('État original du devis', [
                'quote_id' => $quote->id,
                'original_total_ttc' => $quote->total_ttc,
                'original_lines_count' => $quote->lines->count(),
                'original_mode' => $quote->client_provides_sheets ? 'client_fournit' : 'dym_fournit'
            ]);

            // === ÉTAPE 1: MISE À JOUR DONNÉES PRINCIPALES ===
            $quoteUpdateData = [
                'client_provides_sheets' => $clientProvidesSheets,
                'preparation_fee_id' => $validated['preparation_fee_id'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'client_notes' => $validated['client_notes'] ?? null,
            ];

            // Champs optionnels
            if (isset($validated['tva_rate'])) {
                $quoteUpdateData['tva_rate'] = $validated['tva_rate'];
            }
            if (isset($validated['discount_rate'])) {
                $quoteUpdateData['discount_rate'] = $validated['discount_rate'];
            }
            if (isset($validated['valid_until'])) {
                $quoteUpdateData['valid_until'] = $validated['valid_until'];
            }

            $quote->update($quoteUpdateData);

            // === ÉTAPE 2: GESTION DES LIGNES ===
            logger()->info('Début modification des lignes', [
                'nouvelles_lignes_count' => count($validated['lines']),
                'anciennes_lignes_count' => $quote->lines->count()
            ]);

            // Récupérer les IDs des lignes existantes à conserver/modifier
            $submittedLineIds = collect($validated['lines'])
                ->pluck('id')
                ->filter()
                ->toArray();

            // Compter les lignes avant suppression pour le log
            $originalLinesCount = $quote->lines()->count();

            // Supprimer les lignes qui ne sont plus présentes
            $deletedCount = $quote->lines()
                ->whereNotIn('id', $submittedLineIds)
                ->delete();

            if ($deletedCount > 0) {
                logger()->info("Suppression de {$deletedCount} ligne(s) obsolète(s)", [
                    'lignes_supprimees' => $deletedCount,
                    'lignes_conservees' => count($submittedLineIds)
                ]);
            }

            // === ÉTAPE 3: TRAITEMENT LIGNE PAR LIGNE ===
            $totalSheets = 0;
            $totalCutting = 0;
            $totalLaser = 0;
            $linesProcessed = 0;

            foreach ($validated['lines'] as $lineIndex => $lineData) {
                logger()->info("Traitement ligne {$lineIndex}", [
                    'line_id' => $lineData['id'] ?? 'nouvelle',
                    'material_id' => $lineData['material_id'],
                    'thickness_mm' => $lineData['thickness_mm'],
                    'quantity' => $lineData['quantity']
                ]);
                
                // Récupération du matériau
                $material = Material::findOrFail($lineData['material_id']);
                
                // === CALCUL PRIX FEUILLE ===
                $sheetPrice = 0;
                $sheetSubtotal = 0;
                
                if (!$clientProvidesSheets) {
                    // DYM fournit les feuilles - recherche du prix
                    $sheetPriceRecord = SheetPrice::where('material_id', $lineData['material_id'])
                        ->where('thickness_mm', $lineData['thickness_mm'])
                        ->where('active', true)
                        ->where('effective_from', '<=', now())
                        ->where(function($q) {
                            $q->whereNull('effective_until')->orWhere('effective_until', '>=', now());
                        })
                        ->first();
                    
                    if (!$sheetPriceRecord) {
                        DB::rollBack();
                        
                        logger()->error('Prix feuille introuvable lors de la modification', [
                            'material' => $material->name,
                            'thickness' => $lineData['thickness_mm']
                        ]);
                        
                        return response()->json([
                            'success' => false,
                            'message' => "Prix feuille non trouvé pour {$material->name} {$lineData['thickness_mm']}mm",
                            'errors' => ['pricing' => ['Prix feuille manquant']]
                        ], 422);
                    }
                    
                    $sheetPrice = $sheetPriceRecord->unit_price;
                    $sheetSubtotal = $sheetPrice * $lineData['quantity'];
                }
                
                // === CALCUL FORFAIT DÉCOUPE ===
                $cuttingFeeRecord = CuttingFee::where('material_id', $lineData['material_id'])
                    ->where('thickness_from', '<=', $lineData['thickness_mm'])
                    ->where('thickness_to', '>=', $lineData['thickness_mm'])
                    ->where('active', true)
                    ->where('effective_from', '<=', now())
                    ->where(function($q) {
                        $q->whereNull('effective_until')->orWhere('effective_until', '>=', now());
                    })
                    ->first();
                
                if (!$cuttingFeeRecord) {
                    DB::rollBack();
                    
                    logger()->error('Forfait découpe introuvable lors de la modification', [
                        'material' => $material->name,
                        'thickness' => $lineData['thickness_mm']
                    ]);
                    
                    return response()->json([
                        'success' => false,
                        'message' => "Forfait découpe non trouvé pour {$material->name} {$lineData['thickness_mm']}mm",
                        'errors' => ['pricing' => ['Forfait découpe manquant']]
                    ], 422);
                }
                
                


                $cuttingFee = $cuttingFeeRecord->fee_amount;
                $cuttingSubtotal = $cuttingFee * $lineData['quantity'];
                
                // === CALCUL COÛT LASER ===
                $laserTimePerSheet = $lineData['laser_time_per_sheet'] ?? 0;
                // $laserCostPerSecond = $quote->laser_cost_per_second;
                $laserCostPerSecond = $currentLaserCost;
                $laserSubtotal = $laserTimePerSheet * $laserCostPerSecond * $lineData['quantity'];
                
                // === TOTAL LIGNE ===
                $lineTotal = $sheetSubtotal + $cuttingSubtotal + $laserSubtotal;
                
                // === CRÉATION OU MISE À JOUR LIGNE ===
                $lineUpdateData = [
                    'quote_id' => $quote->id,
                    'material_id' => $lineData['material_id'],
                    'line_type' => $lineData['line_type'],
                    'thickness_mm' => $lineData['thickness_mm'],
                    'quantity' => $lineData['quantity'],
                    'sheet_unit_price' => $sheetPrice,
                    'cutting_fee' => $cuttingFee,
                    'laser_time_per_sheet' => $laserTimePerSheet,
                    'laser_cost_per_second' => $laserCostPerSecond,
                    'sheet_subtotal' => $sheetSubtotal,
                    'cutting_subtotal' => $cuttingSubtotal,
                    'laser_subtotal' => $laserSubtotal,
                    'line_total' => $lineTotal,
                    'include_sheet_price' => !$clientProvidesSheets,
                    'laser_time_confirmed' => $laserTimePerSheet > 0,
                    'sort_order' => $lineIndex + 1
                ];

                if (!empty($lineData['id'])) {
                    // Mise à jour ligne existante
                    $quoteLine = QuoteLine::findOrFail($lineData['id']);
                    $quoteLine->update($lineUpdateData);
                    logger()->info("Ligne {$lineData['id']} mise à jour");
                } else {
                    // Création nouvelle ligne
                    $quoteLine = QuoteLine::create($lineUpdateData);
                    logger()->info("Nouvelle ligne {$quoteLine->id} créée");
                }
                
                if (isset($lineData['dxf_file']) && $lineData['dxf_file']) {
                    try {
                        $dxfFile = DxfFile::createFromUpload($lineData['dxf_file'], $quote);
                        $dxfFile->update(['quote_line_id' => $quoteLine->id]);
                        
                        logger()->info("Fichier DXF uploadé pour ligne {$quoteLine->id}", [
                            'dxf_file_id' => $dxfFile->id,
                            'filename' => $dxfFile->original_name
                        ]);
                    } catch (\Exception $dxfError) {
                        logger()->warning("Erreur upload DXF ligne {$quoteLine->id}", [
                            'error' => $dxfError->getMessage()
                        ]);
                        // Ne pas faire échouer la modification pour un problème de fichier
                    }
                }

                // === ACCUMULATION TOTAUX ===
                $totalSheets += $sheetSubtotal;
                $totalCutting += $cuttingSubtotal;
                $totalLaser += $laserSubtotal;
                $linesProcessed++;
            }

            // === ÉTAPE 4: CALCULS TOTAUX FINAUX ===
            $preparationFeeAmount = 0;
            if ($quote->preparation_fee_id) {
                $prepFee = PreparationFee::find($quote->preparation_fee_id);
                $preparationFeeAmount = $prepFee ? $prepFee->fee_amount : 0;
            }
            
            $totalHT = $totalSheets + $totalCutting + $totalLaser + $preparationFeeAmount;
            
            // Application remise si définie
            if ($quote->discount_rate > 0) {
                $discountAmount = $totalHT * ($quote->discount_rate / 100);
                $totalHT -= $discountAmount;
            }
            
            // $tvaAmount = $totalHT * ($quote->tva_rate / 100);
            $tvaAmount = $totalHT * ($currentTvaRate / 100);

            $totalTTC = $totalHT + $tvaAmount;
            
            // Statut selon temps laser
            $hasLaserTime = $totalLaser > 0;
            // $newStatus = $hasLaserTime ? 'en_attente_temps' : 'provisoire';
            $newStatus = $this->calculateQuoteStatus($quote, $validated['lines'], true);
            
            // === MISE À JOUR DEVIS AVEC TOTAUX ===
            $quote->update([
                'subtotal_sheets' => $totalSheets,
                'subtotal_cutting' => $totalCutting, 
                'subtotal_laser' => $totalLaser,
                'preparation_fee_amount' => $preparationFeeAmount,
                'total_ht' => $totalHT,
                'tva_amount' => $tvaAmount,
                'total_ttc' => $totalTTC,
                'status' => $newStatus
            ]);

            // === HISTORIQUE ===
            if (method_exists($quote, 'logHistory')) {
                $quote->logHistory('updated', $originalQuote, $quote->fresh()->toArray());
            }
            
            // Invalider caches
            Cache::forget('quote_stats');
            Cache::forget("quote_details_{$quote->id}");
            
            // === COMMIT TRANSACTION ===
            DB::commit();
            
            // envoie de notification à l'utilisateur qui a créer le devis
            NotificationService::notifyQuoteUpdated($quote, $originalQuote);

            logger()->info('=== DEVIS MODIFIÉ AVEC SUCCÈS ===', [
                'quote_id' => $quote->id,
                'quote_number' => $quote->quote_number,
                'ancien_total_ttc' => $originalQuote['total_ttc'] ?? 0,
                'nouveau_total_ttc' => $quote->total_ttc,
                'lines_processed' => $linesProcessed,
                'nouveau_status' => $quote->status
            ]);

            // === RÉPONSE ===
            $message = "Devis {$quote->quote_number} mis à jour avec succès.";
            
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'quote' => [
                        'id' => $quote->id,
                        'quote_number' => $quote->quote_number,
                        'total_ttc' => $quote->total_ttc,
                        'status' => $quote->status
                    ],
                    'redirect' => route('quotes.show', $quote)
                ], 200);
            }

            return redirect()
                ->route('quotes.show', $quote)
                ->with('success', $message);

        } catch (\Exception $e) {
            DB::rollBack();
            
            logger()->error('=== ERREUR MODIFICATION DEVIS ===', [
                'quote_id' => $quote->id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'user_id' => auth()->id(),
                'input_data' => $inputData ?? null
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la mise à jour du devis. Veuillez réessayer.',
                    'errors' => ['system' => ['Erreur système']]
                ], 500);
            }

            return back()
                ->withInput()
                ->with('error', 'Erreur lors de la mise à jour du devis: ' . $e->getMessage());
        }
    }

    












    // suppressin de devis
    public function destroy(Request $request, Quote $quote): RedirectResponse|JsonResponse
    {
        logger()->info('=== DÉBUT SUPPRESSION DEVIS ===', [
            'quote_id' => $quote->id,
            'quote_number' => $quote->quote_number,
            'status' => $quote->status,
            'is_ajax' => $request->wantsJson(),
            'user_id' => auth()->id()
        ]);

        try {
            // Vérification si le devis peut être supprimé
            if ($quote->is_finalized) {
                logger()->warning('Tentative de suppression devis finalisé', [
                    'quote_id' => $quote->id,
                    'status' => $quote->status
                ]);

                if ($request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Impossible de supprimer un devis finalisé.',
                        'errors' => ['quote' => ['Devis finalisé']]
                    ], 422);
                }

                return back()->with('error', 'Impossible de supprimer un devis finalisé.');
            }

            // Vérifications supplémentaires selon le statut
            if (in_array($quote->status, ['definitif','envoye','accepte'])) {
                $errorMessage = "Impossible de supprimer un devis avec le statut '{$quote->status}'.";
                
                logger()->warning('Tentative suppression devis avec statut protégé', [
                    'quote_id' => $quote->id,
                    'status' => $quote->status
                ]);

                if ($request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $errorMessage,
                        'errors' => ['quote' => ['Statut protégé']]
                    ], 422);
                }

                return back()->with('error', $errorMessage);
            }

            DB::beginTransaction();

            // Sauvegarder les informations avant suppression
            $quoteNumber = $quote->quote_number;
            $clientName = $quote->client->company_name ?? 'Client inconnu';
            $totalTTC = $quote->total_ttc;
            
            // Log de l'historique avant suppression (si la méthode existe)
            if (method_exists($quote, 'logHistory')) {
                try {
                    // Utiliser 'deleted' qui sera maintenant dans l'enum
                    $quote->logHistory('deleted', $quote->only([
                        'id', 'quote_number', 'client_id', 'status', 'total_ttc'
                    ]), []);
                } catch (\Exception $historyError) {
                    // Ne pas faire échouer la suppression pour un problème d'historique
                    logger()->warning('Erreur lors de l\'enregistrement de l\'historique', [
                        'quote_id' => $quote->id,
                        'history_error' => $historyError->getMessage()
                    ]);
                }
            }

            activity()
            ->performedOn($quote)
            ->causedBy(auth()->user())
            ->withProperties([
                'quote_number' => $quoteNumber,
                'client_name' => $clientName,
                'total_ttc' => $totalTTC,
                'status' => $quote->status,
                'lines_count' => $quote->lines->count(),
                'deletion_reason' => $request->input('reason', 'Non spécifiée'),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent()
            ])
            ->log("Suppression du devis {$quoteNumber} ({$clientName}) d'un montant de " . number_format($totalTTC, 0, ',', ' ') . " FCFA");

            // === SUPPRESSION DES FICHIERS DXF ===
            $deletedFiles = 0;
            $deletedLinesWithFiles = 0;

            // Récupérer tous les fichiers DXF associés au devis
            $dxfFiles = $quote->dxfFiles; // Fichiers globaux du devis
            $lineDxfFiles = $quote->lines()->with('dxfFile')->get()
                ->pluck('dxfFile')
                ->filter(); // Enlever les nulls

            logger()->info('Suppression fichiers DXF', [
                'quote_id' => $quote->id,
                'global_dxf_count' => $dxfFiles->count(),
                'line_dxf_count' => $lineDxfFiles->count()
            ]);

            // Supprimer fichiers DXF globaux du devis
            foreach ($dxfFiles as $dxfFile) {
                try {
                    // Supprimer le fichier physique
                    if ($dxfFile->file_path && Storage::exists($dxfFile->file_path)) {
                        Storage::delete($dxfFile->file_path);
                    }
                    
                    // Supprimer l'enregistrement en BD
                    $dxfFile->delete();
                    $deletedFiles++;
                    
                    logger()->info("Fichier DXF global supprimé", [
                        'dxf_file_id' => $dxfFile->id,
                        'file_path' => $dxfFile->file_path
                    ]);
                } catch (\Exception $fileError) {
                    logger()->warning("Erreur suppression fichier DXF global", [
                        'dxf_file_id' => $dxfFile->id,
                        'error' => $fileError->getMessage()
                    ]);
                }
            }

            // Supprimer fichiers DXF des lignes
            foreach ($lineDxfFiles as $dxfFile) {
                try {
                    // Supprimer le fichier physique
                    if ($dxfFile->file_path && Storage::exists($dxfFile->file_path)) {
                        Storage::delete($dxfFile->file_path);
                    }
                    
                    // Supprimer l'enregistrement en BD
                    $dxfFile->delete();
                    $deletedFiles++;
                    $deletedLinesWithFiles++;
                    
                    logger()->info("Fichier DXF de ligne supprimé", [
                        'dxf_file_id' => $dxfFile->id,
                        'file_path' => $dxfFile->file_path
                    ]);
                } catch (\Exception $fileError) {
                    logger()->warning("Erreur suppression fichier DXF de ligne", [
                        'dxf_file_id' => $dxfFile->id,
                        'error' => $fileError->getMessage()
                    ]);
                }
            }

            // Suppression en cascade des lignes (si pas de contraintes FK)
            $deletedLines = $quote->lines()->count();
            $quote->lines()->delete();

            // Suppression du devis principal
            $quote->delete();

            // Invalider les caches
            Cache::forget('quote_stats');
            Cache::forget("quote_details_{$quote->id}");

            // Invalider les caches de listing seulement si supporté
            if (method_exists(Cache::getStore(), 'tags')) {
                Cache::tags(['quotes'])->flush();
            } else {
                // Fallback pour les drivers sans support des tags
                $cacheKeys = ['quotes_list', 'quotes_stats', 'quotes_filters'];
                foreach ($cacheKeys as $key) {
                    Cache::forget($key);
                }
            }

            DB::commit();

            logger()->info('=== DEVIS SUPPRIMÉ AVEC SUCCÈS ===', [
                'quote_number' => $quoteNumber,
                'client_name' => $clientName,
                'total_ttc' => $totalTTC,
                'deleted_lines' => $deletedLines,
                'deleted_dxf_files' => $deletedFiles,
                'user_id' => auth()->id()
            ]);

            $successMessage = "Devis {$quoteNumber} supprimé avec succès.";
            if ($deletedFiles > 0) {
                $successMessage .= " {$deletedFiles} fichier(s) DXF supprimé(s).";
            }

            // Réponse selon le type de requête
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $successMessage,
                    'data' => [
                        'quote_number' => $quoteNumber,
                        'client_name' => $clientName,
                        'deleted_lines_count' => $deletedLines,
                        'deleted_files_count' => $deletedFiles
                    ]
                ], 200);
            }

            return redirect()
                ->route('quotes.index')
                ->with('success', $successMessage);

        } catch (\Exception $e) {
            DB::rollBack();
            
            logger()->error('=== ERREUR SUPPRESSION DEVIS ===', [
                'quote_id' => $quote->id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'user_id' => auth()->id()
            ]);

            $errorMessage = 'Erreur lors de la suppression: ' . $e->getMessage();

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la suppression du devis.',
                    'errors' => ['system' => [$e->getMessage()]]
                ], 500);
            }

            return back()->with('error', $errorMessage);
        }
    }
    /**
     * Duplicate a quote.
     */
    public function duplicate(Quote $quote): RedirectResponse
    {
        try {
            $newQuote = $quote->duplicate();

            return redirect()
                ->route('quotes.edit', $newQuote)
                ->with('success', "Devis dupliqué avec succès. Nouveau numéro: {$newQuote->quote_number}");

        } catch (\Exception $e) {
            return back()
                ->with('error', 'Erreur lors de la duplication: ' . $e->getMessage());
        }
    }

    /**
     * Switch between client/DYM sheet mode.
     */
    public function switchMode(Quote $quote): RedirectResponse
    {
        if (!$quote->is_editable) {
            return back()->with('error', 'Ce devis ne peut plus être modifié.');
        }

        try {
            $oldMode = $quote->client_provides_sheets;
            $newMode = !$oldMode;

            $quote->update(['client_provides_sheets' => $newMode]);

            // Mettre à jour toutes les lignes
            foreach ($quote->lines as $line) {
                $line->switchMode(!$newMode);
            }

            $quote->calculateTotals();
            $quote->save();

            $modeLabel = $newMode ? 'Client fournit les feuilles' : 'DYM fournit les feuilles';

            return back()->with('success', "Mode changé vers: {$modeLabel}");

        } catch (\Exception $e) {
            return back()->with('error', 'Erreur lors du changement de mode: ' . $e->getMessage());
        }
    }

    /**
     * Send quote to client.
     */
    public function send(Quote $quote): RedirectResponse
    {
        try {
            if (!$quote->is_finalized) {
                return back()->with('error', 'Le devis doit être finalisé avant envoi.');
            }

            $quote->sendToClient();

            // Ici on pourrait envoyer l'email au client
            // Mail::to($quote->client->email)->send(new QuoteMail($quote));

            return back()->with('success', 'Devis envoyé au client avec succès.');

        } catch (\Exception $e) {
            return back()->with('error', 'Erreur lors de l\'envoi: ' . $e->getMessage());
        }
    }

    /**
     * Mark quote as accepted.
     */
    public function accept(Quote $quote): RedirectResponse
    {
        try {
            $quote->markAsAccepted();

            return back()->with('success', 'Devis marqué comme accepté.');

        } catch (\Exception $e) {
            return back()->with('error', 'Erreur: ' . $e->getMessage());
        }
    }

    /**
     * Mark quote as refused.
     */
    public function refuse(Quote $quote, Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => 'nullable|string|max:1000'
        ]);

        try {
            $quote->update([
                'status' => 'refuse',
                'notes' => $quote->notes . "\n\nRefusé: " . ($validated['reason'] ?? 'Aucune raison spécifiée')
            ]);

            $quote->logHistory('client_response', ['response' => 'refused', 'reason' => $validated['reason']]);

            return back()->with('info', 'Devis marqué comme refusé.');

        } catch (\Exception $e) {
            return back()->with('error', 'Erreur: ' . $e->getMessage());
        }
    }

    /**
     * Cancel a quote.
     */
    public function cancel(Quote $quote, Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:1000'
        ]);

        try {
            $quote->update([
                'status' => 'annule',
                'notes' => $quote->notes . "\n\nAnnulé: " . $validated['reason']
            ]);

            $quote->logHistory('cancelled', ['reason' => $validated['reason']]);

            return back()->with('info', 'Devis annulé.');

        } catch (\Exception $e) {
            return back()->with('error', 'Erreur: ' . $e->getMessage());
        }
    }

    /**
     * Finalize quote with laser time.
     */
    public function finalize(Quote $quote, Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'laser_time_seconds' => 'required|numeric|min:0'
        ]);

        try {
            $quote->finalizeWithLaserTime($validated['laser_time_seconds']);

            return back()->with('success', 'Devis finalisé avec le temps laser.');

        } catch (\Exception $e) {
            return back()->with('error', 'Erreur lors de la finalisation: ' . $e->getMessage());
        }
    }

    /**
     * Show quote preview for client.
     */
    public function preview(Quote $quote): View
    {
        $quote->load(['client', 'lines.material', 'preparationFee']);

        return view('quotes.preview', compact('quote'));
    }

    /**
     * Show quote timeline.
     */
    public function timeline(Quote $quote): View
    {
        $quote->load(['histories.user']);

        return view('quotes.timeline', compact('quote'));
    }

    /**
     * Client view of quote (public).
     */
    public function clientView(Quote $quote): View
    {
        $quote->load(['client', 'lines.material', 'preparationFee']);

        return view('quotes.client-view', compact('quote'));
    }

    /**
     * Client accepts quote (public).
     */
    public function clientAccept(Quote $quote, Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_signature' => 'nullable|string',
            'client_notes' => 'nullable|string|max:1000'
        ]);

        try {
            $quote->markAsAccepted();
            
            if ($validated['client_notes']) {
                $quote->update(['client_notes' => $validated['client_notes']]);
            }

            return back()->with('success', 'Devis accepté avec succès. Nous vous contacterons prochainement.');

        } catch (\Exception $e) {
            return back()->with('error', 'Erreur lors de l\'acceptation: ' . $e->getMessage());
        }
    }

    /**
     * Search quotes.
     */
    public function search(Request $request): JsonResponse
    {
        $search = $request->input('q');
        
        if (strlen($search) < 2) {
            return response()->json([]);
        }

        $quotes = Quote::search($search)
            ->with('client')
            ->limit(10)
            ->get()
            ->map(function ($quote) {
                return [
                    'id' => $quote->id,
                    'quote_number' => $quote->quote_number,
                    'client_name' => $quote->client->company_name,
                    'status' => $quote->status_label,
                    'total' => $quote->formatted_total,
                    'created_at' => $quote->created_at->format('d/m/Y'),
                    'url' => route('quotes.show', $quote)
                ];
            });

        return response()->json($quotes);
    }

    /**
     * Get quote alerts and warnings.
     */
    private function getQuoteAlerts(Quote $quote): array
    {
        $alerts = [];

        // Devis expiré
        if ($quote->valid_until && $quote->valid_until < now()) {
            $alerts[] = [
                'type' => 'warning',
                'message' => 'Ce devis a expiré le ' . $quote->valid_until->format('d/m/Y')
            ];
        }

        // Devis bientôt expiré
        if ($quote->valid_until && $quote->valid_until < now()->addDays(7) && $quote->valid_until > now()) {
            $alerts[] = [
                'type' => 'info',
                'message' => 'Ce devis expire le ' . $quote->valid_until->format('d/m/Y')
            ];
        }

        // Pas de temps laser
        if (in_array($quote->status, ['provisoire', 'en_attente_temps']) && !$quote->laser_time_seconds) {
            $alerts[] = [
                'type' => 'warning',
                'message' => 'Temps laser non défini. Uploadez un fichier DXF pour analyse.'
            ];
        }

        // Tarification incomplète
        foreach ($quote->lines as $line) {
            $errors = $line->validateLineData();
            if (!empty($errors)) {
                $alerts[] = [
                    'type' => 'error',
                    'message' => "Ligne {$line->id}: " . implode(', ', $errors)
                ];
            }
        }

        return $alerts;
    }





    


    /**
     * ==========================================
     * SUPPRESSION EN LOT DE DEVIS
     * ==========================================
     */
    public function bulkDelete(Request $request): JsonResponse
    {
        // Validation des données
        $validated = $request->validate([
            'quote_ids' => 'required|array|min:1',
            'quote_ids.*' => 'required|integer|exists:quotes,id'
        ]);

        try {
            $quoteIds = $validated['quote_ids'];
            
            // Vérifier les permissions et l'état des devis
            $quotes = Quote::whereIn('id', $quoteIds)->get();
            
            $deletableQuotes = [];
            $nonDeletableQuotes = [];
            
            foreach ($quotes as $quote) {
                // Vérifier si le devis peut être supprimé
                if ($quote->is_finalized) {
                    $nonDeletableQuotes[] = $quote->quote_number;
                } else {
                    $deletableQuotes[] = $quote->id;
                }
            }
            
            // Si certains devis ne peuvent pas être supprimés
            if (!empty($nonDeletableQuotes)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Certains devis ne peuvent pas être supprimés car ils sont finalisés : ' . 
                                implode(', ', $nonDeletableQuotes)
                ], 422);
            }
            
            // Supprimer les devis en transaction
            DB::transaction(function () use ($deletableQuotes) {
                // Supprimer les relations dépendantes d'abord
                QuoteLine::whereIn('quote_id', $deletableQuotes)->delete();
                QuoteHistory::whereIn('quote_id', $deletableQuotes)->delete();
                DxfFile::whereIn('quote_id', $deletableQuotes)->delete();
                
                // Supprimer les devis
                Quote::whereIn('id', $deletableQuotes)->delete();
            });
            
            // Invalider le cache des statistiques
            Cache::forget('quote_stats');
            
            // Log de l'action
            logger()->info('Suppression en lot de devis', [
                'user_id' => auth()->id(),
                'quote_ids' => $deletableQuotes,
                'count' => count($deletableQuotes)
            ]);
            
            return response()->json([
                'success' => true,
                'message' => count($deletableQuotes) . ' devis supprimé(s) avec succès.',
                'deleted_count' => count($deletableQuotes)
            ]);
            
        } catch (\Exception $e) {
            logger()->error('Erreur lors de la suppression en lot', [
                'error' => $e->getMessage(),
                'quote_ids' => $quoteIds ?? []
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression des devis.'
            ], 500);
        }
    }

    /**
     * ==========================================
     * EXPORT DES DEVIS
     * ==========================================
     */
    public function export(Request $request)
    {
        // Validation des paramètres
        $validated = $request->validate([
            'format' => 'required|in:excel,pdf',
            'quote_ids' => 'nullable|array',
            'quote_ids.*' => 'integer|exists:quotes,id',
            // Filtres optionnels pour export global
            'status' => 'nullable|string',
            'client_id' => 'nullable|integer|exists:clients,id',
            'sheet_mode' => 'nullable|in:dym,client',
            'search' => 'nullable|string|max:255',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
        ]);

        try {
            // Construction de la requête selon les paramètres
            if (!empty($validated['quote_ids'])) {
                // Export de devis spécifiques
                $query = Quote::whereIn('id', $validated['quote_ids']);
            } else {
                // Export avec filtres (même logique que index)
                $query = Quote::query();
                
                // Application des mêmes filtres que dans index()
                if ($request->filled('status') && $request->status !== 'all') {
                    $query->byStatus($request->status);
                }
                
                if ($request->filled('client_id')) {
                    $query->where('client_id', $request->client_id);
                }
                
                if ($request->filled('sheet_mode')) {
                    $query->bySheetMode($request->sheet_mode === 'client');
                }
                
                if ($request->filled('search')) {
                    $query->search($request->search);
                }
                
                if ($request->filled('date_from') && $request->filled('date_to')) {
                    $query->betweenDates(
                        Carbon::parse($request->date_from),
                        Carbon::parse($request->date_to)
                    );
                }
            }
            
            // Charger les relations nécessaires pour l'export
            $quotes = $query->with([
                'client:id,name,company,email,phone',
                'user:id,name',
                'preparationFee:id,name,fee_amount',
                'lines' => function($query) {
                    $query->with('material:id,name,color')->orderBy('sort_order');
                }
            ])->orderBy('created_at', 'desc')->get();
            
            // Vérifier qu'il y a des données à exporter
            if ($quotes->isEmpty()) {
                return back()->with('warning', 'Aucun devis à exporter avec les critères sélectionnés.');
            }
            
            // Génération du nom de fichier
            $timestamp = now()->format('Y-m-d_H-i-s');
            $filename = "devis_export_{$timestamp}";
            
            // Export selon le format demandé
            switch ($validated['format']) {
                case 'excel':
                    return $this->exportToExcel($quotes, $filename);
                
                case 'pdf':
                    return $this->exportToPdf($quotes, $filename);
                
                default:
                    throw new \InvalidArgumentException('Format d\'export non supporté');
            }
            
        } catch (\Exception $e) {
            logger()->error('Erreur lors de l\'export de devis', [
                'error' => $e->getMessage(),
                'params' => $validated
            ]);
            
            return back()->with('error', 'Erreur lors de l\'export des devis.');
        }
    }

    /**
     * ==========================================
     * EXPORT EXCEL OPTIMISÉ
     * ==========================================
     */
    private function exportToExcel($quotes, string $filename)
    {
        // Préparation des données pour Excel
        $exportData = [];
        $exportData[] = [
            'Numéro Devis',
            'Client',
            'Entreprise',
            'Email',
            'Téléphone',
            'Statut',
            'Mode Feuilles',
            'Nb Lignes',
            'Total HT (FCFA)',
            'TVA (FCFA)',
            'Total TTC (FCFA)',
            'Date Création',
            'Date Envoi',
            'Date Acceptation',
            'Créé par',
            'Notes'
        ];
        
        foreach ($quotes as $quote) {
            $exportData[] = [
                $quote->quote_number,
                $quote->client->name ?? '',
                $quote->client->company ?? '',
                $quote->client->email ?? '',
                $quote->client->phone ?? '',
                $quote->status_label,
                $quote->client_provides_sheets ? 'Client fournit' : 'DYM fournit',
                $quote->lines->count(),
                number_format($quote->total_ht, 0, ',', ' '),
                number_format($quote->tva_amount, 0, ',', ' '),
                number_format($quote->total_ttc, 0, ',', ' '),
                $quote->created_at->format('d/m/Y H:i'),
                $quote->sent_at?->format('d/m/Y H:i') ?? '',
                $quote->accepted_at?->format('d/m/Y H:i') ?? '',
                $quote->user->name ?? '',
                strip_tags($quote->notes ?? '')
            ];
        }
        
        // Création du fichier Excel en mémoire
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Devis Export');
        
        // Insertion des données
        $sheet->fromArray($exportData, null, 'A1');
        
        // Mise en forme
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 
                      'startColor' => ['rgb' => '2563EB']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]
        ];
        
        $sheet->getStyle('A1:P1')->applyFromArray($headerStyle);
        
        // Auto-ajustement des colonnes
        foreach (range('A', 'P') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
        
        // Génération et téléchargement
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        
        $response = new StreamedResponse(function() use ($writer) {
            $writer->save('php://output');
        });
        
        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', "attachment; filename=\"{$filename}.xlsx\"");
        $response->headers->set('Cache-Control', 'max-age=0');
        
        return $response;
    }

    /**
     * ==========================================
     * EXPORT PDF OPTIMISÉ
     * ==========================================
     */
    private function exportToPdf($quotes, string $filename)
    {
        // Création du PDF avec DomPDF
        $pdf = new \Barryvdh\DomPDF\PDF();
        
        // Préparation des données pour la vue
        $data = [
            'quotes' => $quotes,
            'export_date' => now()->format('d/m/Y à H:i'),
            'total_count' => $quotes->count(),
            'total_value' => $quotes->sum('total_ttc')
        ];
        
        // Génération du HTML à partir d'une vue
        $html = view('quotes.export-pdf', $data)->render();
        
        // Configuration et génération du PDF
        $pdf->loadHTML($html);
        $pdf->setPaper('A4', 'landscape');
        $pdf->setOptions([
            'defaultFont' => 'Arial',
            'isRemoteEnabled' => false,
            'isHtml5ParserEnabled' => true,
            'enable_php' => false
        ]);
        
        return $pdf->download("{$filename}.pdf");
    }

    /**
     * ==========================================
     * MÉTHODES D'EXPORT RAPIDE
     * ==========================================
     */
    
    /**
     * Export rapide d'un devis unique
     */
    public function exportSingle(Quote $quote, string $format = 'pdf')
    {
        $quotes = collect([$quote->load(['client', 'user', 'preparationFee', 'lines.material'])]);
        $filename = "devis_{$quote->quote_number}_" . now()->format('Y-m-d');
        
        switch ($format) {
            case 'excel':
                return $this->exportToExcel($quotes, $filename);
            case 'pdf':
                return $this->exportToPdf($quotes, $filename);
            default:
                throw new \InvalidArgumentException('Format non supporté');
        }
    }

    /**
     * Export des statistiques mensuelles
     */
    public function exportMonthlyStats(int $year, int $month)
    {
        $startDate = Carbon::create($year, $month, 1)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();
        
        $quotes = Quote::with(['client', 'user'])
            ->betweenDates($startDate, $endDate)
            ->orderBy('created_at', 'desc')
            ->get();
        
        $filename = "stats_devis_{$year}_{$month}_" . now()->format('Y-m-d');
        
        return $this->exportToExcel($quotes, $filename);
    }
}