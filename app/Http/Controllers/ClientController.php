<?php

namespace App\Http\Controllers;

use App\Models\Quote;
use App\Models\Client;
use Illuminate\View\View;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Validator;

class ClientController extends Controller
{
   
    // renvoie du json pour une bonne compréhension et analyse du front
    public function index(Request $request): View|JsonResponse
    {
        $query = Client::withCount(['quotes', 'activeQuotes'])
            ->orderBy('company_name');

        // Filtres
        if ($request->filled('search')) {
            $query->search($request->search);
        }

        if ($request->filled('active')) {
            if ($request->active === 'true') {
                $query->active();
            } elseif ($request->active === 'false') {
                $query->where('active', false);
            }
        }

        if ($request->filled('client_type')) {
            $query->byType($request->client_type);
        }

        if ($request->filled('city')) {
            $query->byCity($request->city);
        }

        // Tri
        $sortField = $request->input('sort', 'company_name');
        $sortDirection = $request->input('direction', 'asc');
        $query->orderBy($sortField, $sortDirection);

        $clients = $query->paginate(20)->withQueryString();

        // Données pour les filtres
        $clientTypes = [
            'particulier' => 'Particulier',
            'entreprise' => 'Entreprise',
            'administration' => 'Administration'
        ];

        $cities = Client::distinct('city')
            ->whereNotNull('city')
            ->orderBy('city')
            ->pluck('city')
            ->filter();

        // Statistiques rapides
        $stats = [
            'total' => Client::count(),
            'active' => Client::active()->count(),
            'with_quotes' => Client::has('quotes')->count(),
            'total_quotes' => Quote::count(),
            'recent_clients' => Client::where('created_at', '>=', now()->subDays(30))->count()
        ];

        // ===== AJOUT POUR GÉRER LES REQUÊTES AJAX =====
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'clients' => $clients,
                'stats' => $stats,
                'success' => true
            ]);
        }

        // Retour normal pour les requêtes web
        return view('clients.index', compact('clients', 'clientTypes', 'cities', 'stats'));
    }

    /**
     * Show the form for creating a new client.
     */
    public function create(): View
    {
        return view('clients.create');
    }


    public function store(Request $request): RedirectResponse|JsonResponse
    {
        // === DEBUG INITIAL ===
        logger()->info('=== DÉBUT CRÉATION CLIENT ===', [
            'content_type' => $request->header('Content-Type'),
            'method' => $request->method(),
            'all_data' => $request->all(),
            'json_data' => $request->isJson() ? $request->json()->all() : null
        ]);

        // === RÉCUPÉRATION DES DONNÉES (JSON ou FORM) ===
        $inputData = $request->isJson() ? $request->json()->all() : $request->all();

        // === CONSTRUCTION DYNAMIQUE DES RÈGLES DE VALIDATION ===
        $rules = [
            'client_type' => 'required|in:particulier,entreprise',
            'email' => 'nullable|email|max:255|unique:clients,email',
            'postal_code' => 'nullable|string|max:20',
            'country' => 'nullable|string|max:100',
            'tax_number' => 'nullable|string|max:50',
            'credit_limit' => 'nullable|numeric|min:0',
            'payment_days' => 'nullable|integer|min:1|max:365',
            'discount_rate' => 'nullable|numeric|min:0|max:100',
            'active' => 'boolean',
            'email_notifications' => 'boolean',
            'notes' => 'nullable|string|max:1000',
            'phone' => 'required|string|max:20',
            'city' => 'required|string|max:100',
            'address' => 'nullable|string|max:500'
        ];

        // === VALIDATION DYNAMIQUE SELON LE TYPE DE CLIENT ===
        if (isset($inputData['client_type'])) {
            $clientType = $inputData['client_type'];
            
            if ($clientType === 'particulier') {
                // Pour particulier : name obligatoire, company_name doit être null
                $rules['name'] = 'required|string|max:255';
                $rules['company_name'] = 'nullable';
                $rules['contact_name'] = 'nullable|string|max:255';
                
            } else {
                // Pour entreprise/administration : company_name et contact_name obligatoires
                $rules['company_name'] = 'required|string|max:255';
                $rules['contact_name'] = 'required|string|max:255';
                $rules['name'] = 'nullable|string|max:255';
            }
        }

        // === VALIDATION ===
        $validator = Validator::make($inputData, $rules);

        // === GESTION DES ERREURS DE VALIDATION ===
        if ($validator->fails()) {
            logger()->warning('Validation client échouée', [
                'errors' => $validator->errors()->toArray(),
                'input_data' => $inputData
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Données invalides.',
                    'errors' => $validator->errors(),
                    'validation_failed' => true
                ], 422);
            }

            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        try {
            // === PRÉPARATION DES DONNÉES CLIENT ===
            $clientData = [
                'client_type' => $validated['client_type'],
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'],
                'address' => $validated['address'] ?? null,
                'city' => $validated['city'],
                'postal_code' => $validated['postal_code'] ?? null,
                'country' => $validated['country'] ?? 'Côte d\'Ivoire',
                'tax_number' => $validated['tax_number'] ?? null,
                'credit_limit' => $validated['credit_limit'] ?? 0,
                'payment_days' => $validated['payment_days'] ?? 30,
                'discount_rate' => $validated['discount_rate'] ?? 0,
                'active' => $validated['active'] ?? true,
                'email_notifications' => $validated['email_notifications'] ?? true,
                'notes' => $validated['notes'] ?? null
            ];

            // === ATTRIBUTION DES CHAMPS SELON LE TYPE ===
            if ($validated['client_type'] === 'particulier') {
                // Pour particulier : utiliser le champ name
                $clientData['name'] = $validated['name'];
                $clientData['company_name'] = null;
                $clientData['contact_name'] = $validated['contact_name'] ?? null;
            } else {
                // Pour entreprise/administration
                $clientData['company_name'] = $validated['company_name'];
                $clientData['contact_name'] = $validated['contact_name'];
                $clientData['name'] = $validated['name'] ?? null;
            }

            // === CRÉATION DU CLIENT ===
            $client = Client::create($clientData);

            logger()->info('=== CLIENT CRÉÉ AVEC SUCCÈS ===', [
                'client_id' => $client->id,
                'client_code' => $client->client_code ?? 'N/A',
                'client_type' => $client->client_type,
                'name' => $client->name,
                'company_name' => $client->company_name
            ]);

            // === RÉPONSE ===
            $displayName = $client->client_type === 'particulier' ? $client->name : $client->company_name;
            $message = "Client '{$displayName}' créé avec succès.";

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'client' => [
                        'id' => $client->id,
                        'name' => $client->name,
                        'company_name' => $client->company_name,
                        'display_name' => $displayName,
                        'contact_name' => $client->contact_name,
                        'email' => $client->email,
                        'phone' => $client->phone,
                        'city' => $client->city,
                        'address' => $client->address,
                        'client_type' => $client->client_type,
                        'active' => $client->active,
                        'created_at' => $client->created_at->toISOString(),
                        'quotes_count' => 0,
                        'active_quotes_count' => 0
                    ]
                ], 201);
            }

            return redirect()
                ->route('clients.show', $client)
                ->with('success', $message);

        } catch (\Exception $e) {
            logger()->error('=== ERREUR CRÉATION CLIENT ===', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'input_data' => $inputData ?? null
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la création du client. Veuillez réessayer.',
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
                ->with('error', 'Erreur lors de la création du client: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified client.
     */
    public function show(Client $client): View
    {
        $client->load([
            'quotes' => function ($query) {
                $query->orderBy('created_at', 'desc')->limit(10);
            }
        ]);

        // Statistiques du client
        $stats = $client->getStats();

        // Préférences basées sur l'historique
        $preferences = $client->getQuotePreferences();

        // Analyse financière
        $financialAnalysis = [
            'pending_amount' => $client->getPendingAmount(),
            'credit_usage' => $client->credit_limit > 0 ? 
                ($client->getPendingAmount() / $client->credit_limit) * 100 : 0,
            'average_payment_delay' => $this->getAveragePaymentDelay($client),
            'largest_quote' => $client->quotes()->max('total_ttc') ?? 0
        ];

        // Évolution des devis par mois (12 derniers mois)
        $quotesEvolution = $this->getQuotesEvolution($client);
        // Préférences basées sur l'historique
        $preferences = [
            'preferred_sheet_mode' => $client->getPreferredSheetMode(),
            'common_materials' => $client->getCommonMaterials(),
            'common_thicknesses' => $client->getCommonThicknesses(),
            'average_discount' => $client->getAverageDiscount(),
            'detailed_preferences' => $client->getDetailedPreferences()
        ];

        return view('clients.show', compact(
            'client', 'stats', 'preferences', 'financialAnalysis', 'quotesEvolution'
        ));
    }

    /**
     * Show the form for editing the specified client.
     */
    public function edit(Client $client): View
    {
        return view('clients.edit', compact('client'));
    }

    /**
     * Update the specified client.
     */
    public function update(Request $request, Client $client): RedirectResponse|JsonResponse
    {
        // === DEBUG INITIAL ===
        logger()->info('=== DÉBUT MISE À JOUR CLIENT ===', [
            'client_id' => $client->id,
            'current_type' => $client->client_type,
            'content_type' => $request->header('Content-Type'),
            'method' => $request->method(),
            'all_data' => $request->all(),
            'json_data' => $request->isJson() ? $request->json()->all() : null
        ]);

        // === RÉCUPÉRATION DES DONNÉES (JSON ou FORM) ===
        $inputData = $request->isJson() ? $request->json()->all() : $request->all();

        // === CONSTRUCTION DYNAMIQUE DES RÈGLES DE VALIDATION ===
        $rules = [
            'client_type' => 'required|in:particulier,entreprise,administration',
            'email' => 'nullable|email|max:255|unique:clients,email,' . $client->id,
            'postal_code' => 'nullable|string|max:20',
            'country' => 'nullable|string|max:100',
            'tax_number' => 'nullable|string|max:50',
            'credit_limit' => 'nullable|numeric|min:0',
            'payment_days' => 'nullable|integer|min:1|max:365',
            'discount_rate' => 'nullable|numeric|min:0|max:100',
            'active' => 'boolean',
            'email_notifications' => 'boolean',
            'notes' => 'nullable|string|max:1000',
            'phone' => 'required|string|max:20',
            'city' => 'required|string|max:100',
            'address' => 'nullable|string|max:500'
        ];

        // === VALIDATION DYNAMIQUE SELON LE TYPE DE CLIENT ===
        if (isset($inputData['client_type'])) {
            $clientType = $inputData['client_type'];
            
            if ($clientType === 'particulier') {
                // Pour particulier : name obligatoire, company_name doit être null
                $rules['name'] = 'required|string|max:255';
                $rules['company_name'] = 'nullable';
                $rules['contact_name'] = 'nullable|string|max:255';
                
            } else {
                // Pour entreprise/administration : company_name et contact_name obligatoires
                $rules['company_name'] = 'required|string|max:255';
                $rules['contact_name'] = 'required|string|max:255';
                $rules['name'] = 'nullable|string|max:255';
            }
        }

        // === VALIDATION ===
        $validator = Validator::make($inputData, $rules);

        // === GESTION DES ERREURS DE VALIDATION ===
        if ($validator->fails()) {
            logger()->warning('Validation mise à jour client échouée', [
                'client_id' => $client->id,
                'errors' => $validator->errors()->toArray(),
                'input_data' => $inputData
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Données invalides.',
                    'errors' => $validator->errors(),
                    'validation_failed' => true
                ], 422);
            }

            return back()->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        try {
            // === PRÉPARATION DES DONNÉES CLIENT ===
            $clientData = [
                'client_type' => $validated['client_type'],
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'],
                'address' => $validated['address'] ?? null,
                'city' => $validated['city'],
                'postal_code' => $validated['postal_code'] ?? null,
                'country' => $validated['country'] ?? 'Côte d\'Ivoire',
                'tax_number' => $validated['tax_number'] ?? null,
                'credit_limit' => $validated['credit_limit'] ?? 0,
                'payment_days' => $validated['payment_days'] ?? 30,
                'discount_rate' => $validated['discount_rate'] ?? 0,
                'active' => $validated['active'] ?? true,
                'email_notifications' => $validated['email_notifications'] ?? true,
                'notes' => $validated['notes'] ?? null
            ];

            // === ATTRIBUTION DES CHAMPS SELON LE TYPE ===
            if ($validated['client_type'] === 'particulier') {
                // Pour particulier : utiliser le champ name
                $clientData['name'] = $validated['name'];
                $clientData['company_name'] = null;
                $clientData['contact_name'] = $validated['contact_name'] ?? null;
            } else {
                // Pour entreprise/administration
                $clientData['company_name'] = $validated['company_name'];
                $clientData['contact_name'] = $validated['contact_name'];
                $clientData['name'] = $validated['name'] ?? null;
            }

            // === MISE À JOUR DU CLIENT ===
            $client->update($clientData);

            logger()->info('=== CLIENT MIS À JOUR AVEC SUCCÈS ===', [
                'client_id' => $client->id,
                'client_type' => $client->client_type,
                'name' => $client->name,
                'company_name' => $client->company_name
            ]);

            // === RÉPONSE ===
            $displayName = $client->client_type === 'particulier' ? $client->name : $client->company_name;
            $message = "Client '{$displayName}' mis à jour avec succès.";

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'client' => [
                        'id' => $client->id,
                        'name' => $client->name,
                        'company_name' => $client->company_name,
                        'display_name' => $displayName,
                        'contact_name' => $client->contact_name,
                        'email' => $client->email,
                        'phone' => $client->phone,
                        'city' => $client->city,
                        'address' => $client->address,
                        'client_type' => $client->client_type,
                        'active' => $client->active,
                        'notes' => $client->notes,
                        'updated_at' => $client->updated_at->toISOString(),
                        'quotes_count' => $client->quotes()->count(),
                        'active_quotes_count' => $client->quotes()->where('status', '!=', 'rejected')->count()
                    ]
                ], 200);
            }

            return redirect()
                ->route('clients.show', $client)
                ->with('success', $message);

        } catch (\Exception $e) {
            logger()->error('=== ERREUR MISE À JOUR CLIENT ===', [
                'client_id' => $client->id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'input_data' => $inputData ?? null
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la mise à jour du client. Veuillez réessayer.',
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
                ->with('error', 'Erreur lors de la mise à jour du client: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified client.
     */
    public function destroy(Client $client): RedirectResponse
    {
        try {
            // Vérifier s'il y a des devis
            if ($client->quotes()->exists()) {
                return back()->with('error', 
                    'Impossible de supprimer ce client car il a des devis associés.');
            }

            $clientName = $client->company_name;
            $client->delete();

            return redirect()
                ->route('clients.index')
                ->with('success', "Client '{$clientName}' supprimé avec succès.");

        } catch (\Exception $e) {
            return back()
                ->with('error', 'Erreur lors de la suppression: ' . $e->getMessage());
        }
    }

    /**
     * Display client's quotes.
     */
    public function quotes(Client $client, Request $request): View
    {
        $query = $client->quotes()->with(['user', 'preparationFee'])
            ->orderBy('created_at', 'desc');

        // Filtres
        if ($request->filled('status')) {
            $query->byStatus($request->status);
        }

        if ($request->filled('date_from') && $request->filled('date_to')) {
            $query->whereBetween('created_at', [
                $request->date_from,
                $request->date_to
            ]);
        }

        $quotes = $query->paginate(15)->withQueryString();

        // Statistiques des devis du client
        $quoteStats = [
            'total' => $client->quotes()->count(),
            'by_status' => $client->quotes()
                ->selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->pluck('count', 'status')
                ->toArray(),
            'total_value' => $client->quotes()->sum('total_ttc'),
            'accepted_value' => $client->quotes()->where('status', 'accepte')->sum('total_ttc')
        ];

        return view('clients.quotes', compact('client', 'quotes', 'quoteStats'));
    }

    /**
     * Get client statistics for API.
     */
    public function stats(Client $client): JsonResponse
    {
        $stats = $client->getStats();
        $financialAnalysis = [
            'pending_amount' => $client->getPendingAmount(),
            'credit_usage' => $client->credit_limit > 0 ? 
                ($client->getPendingAmount() / $client->credit_limit) * 100 : 0
        ];

        return response()->json([
            'stats' => $stats,
            'financial' => $financialAnalysis,
            'can_create_quote' => $client->canCreateQuote()
        ]);
    }

    /**
     * Toggle client active status.
     */
    public function toggleStatus(Client $client): JsonResponse
    {
        try {
            $client->update(['active' => !$client->active]);

            return response()->json([
                'success' => true,
                'active' => $client->active,
                'message' => $client->active 
                    ? "Client '{$client->company_name}' activé." 
                    : "Client '{$client->company_name}' désactivé."
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du changement de statut: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Search clients for autocomplete.
     */
    // public function search(Request $request): JsonResponse
    // {
    //     $search = $request->input('q');
        
    //     if (strlen($search) < 2) {
    //         return response()->json([]);
    //     }

    //     $clients = Client::active()
    //         ->search($search)
    //         ->limit(10)
    //         ->get()
    //         ->map(function ($client) {
    //             return [
    //                 'id' => $client->id,
    //                 'client_code' => $client->client_code,
    //                 'company_name' => $client->company_name,
    //                 'contact_name' => $client->contact_name,
    //                 // 'email' => $client->email,
    //                 // 'mobile' => $client->full_name,
    //                 // 'client_type' => $client->client_type_label,
    //                 // 'quotes_count' => $client->quotes()->count(),
    //                 // 'last_quote_date' => $client->getLastQuote()?->created_at?->format('d/m/Y')
    //             ];
    //         });

    //     dd($clients);
    //     return response()->json($clients);
    // }

    /**
     * Recherche de clients pour autocomplétion
     * 
     * @param Request $request Requête contenant le paramètre 'q'
     * @return JsonResponse Liste des clients correspondants
     * 
     * @throws \Illuminate\Database\QueryException En cas d'erreur SQL
     */
    public function search(Request $request): JsonResponse
    {
        try {
            $search = $request->input('q', '');
            
            // Validation du paramètre
            if (strlen($search) < 2) {
                return response()->json([]);
            }

            // Requête sécurisée avec :
            // - Limitation des résultats
            // - Champs explicitement sélectionnés
            // - Protection contre les injections SQL
            $clients = Client::query()
                ->select([
                    'id',
                    'client_code',
                    'company_name',
                    'name',
                    'email',
                    'phone'
                ])
                ->where(function($query) use ($search) {
                    $query->where('company_name', 'LIKE', "%{$search}%")
                        ->orWhere('name', 'LIKE', "%{$search}%")
                        ->orWhere('email', 'LIKE', "%{$search}%")
                        ->orWhere('phone', 'LIKE', "%{$search}%");
                })
                ->active() // Scopage des clients actifs uniquement
                ->orderBy('company_name')
                ->limit(10)
                ->get()
                ->map(function ($client) {
                    return [
                        'id' => $client->id,
                        'client_code' => $client->client_code,
                        'company_name' => $client->company_name,
                        'name' => $client->name,
                        'email' => $client->email,
                        'phone' => $client->phone
                    ];
                });

            return response()->json($clients);

        } catch (\Exception $e) {
            // Log l'erreur complète pour le débogage
            \Log::error("Erreur recherche client: " . $e->getMessage(), [
                'search' => $search,
                'trace' => $e->getTraceAsString()
            ]);
            
            // Retourne un tableau vide en cas d'erreur
            return response()->json([], 500);
        }
    }












    /**
     * Import clients from file.
     */
    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => 'required|file|mimes:xlsx,csv',
            'update_existing' => 'boolean'
        ]);

        try {
            // Ici on implémenterait l'import Excel/CSV
            // Excel::import(new ClientsImport($validated['update_existing']), $request->file('file'));

            return back()->with('success', 'Clients importés avec succès.');

        } catch (\Exception $e) {
            return back()->with('error', 'Erreur lors de l\'import: ' . $e->getMessage());
        }
    }

    /**
     * Export clients data.
     */
    public function export(Request $request)
    {
        $format = $request->input('format', 'xlsx');
        $filters = $request->only(['active', 'client_type', 'city']);
        
        // Ici on implémenterait l'export Excel/CSV
        // return Excel::download(new ClientsExport($filters), "clients.{$format}");
        
        return back()->with('info', 'Fonctionnalité d\'export en cours de développement.');
    }

    /**
     * Bulk operations on clients.
     */
    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => 'required|in:activate,deactivate,delete,export',
            'clients' => 'required|array|min:1',
            'clients.*' => 'exists:clients,id'
        ]);

        try {
            $clients = Client::whereIn('id', $validated['clients']);
            $count = $clients->count();

            switch ($validated['action']) {
                case 'activate':
                    $clients->update(['active' => true]);
                    $message = "{$count} client(s) activé(s).";
                    break;

                case 'deactivate':
                    $clients->update(['active' => false]);
                    $message = "{$count} client(s) désactivé(s).";
                    break;

                case 'delete':
                    // Vérifier les dépendances
                    $hasQuotes = $clients->whereHas('quotes')->exists();
                    if ($hasQuotes) {
                        return back()->with('error', 
                            'Certains clients ne peuvent pas être supprimés car ils ont des devis.');
                    }
                    
                    $clients->delete();
                    $message = "{$count} client(s) supprimé(s).";
                    break;

                case 'export':
                    // Déclencher l'export pour les clients sélectionnés
                    $message = "Export de {$count} client(s) en cours.";
                    break;
            }

            return back()->with('success', $message);

        } catch (\Exception $e) {
            return back()->with('error', 'Erreur lors de l\'opération: ' . $e->getMessage());
        }
    }

    /**
     * Create quote for client.
     */
    public function createQuote(Client $client): RedirectResponse
    {
        $canCreate = $client->canCreateQuote();
        
        if (!$canCreate['can_create']) {
            return back()->with('error', 'Impossible de créer un devis: ' . implode(', ', $canCreate['reasons']));
        }

        return redirect()->route('quotes.create', ['client_id' => $client->id]);
    }

    /**
     * Helper: Get quotes evolution for client.
     */
    private function getQuotesEvolution(Client $client): array
    {
        $evolution = [];
        
        for ($i = 11; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $monthlyQuotes = $client->quotes()
                ->whereYear('created_at', $month->year)
                ->whereMonth('created_at', $month->month)
                ->get();

            $evolution[] = [
                'month' => $month->format('M Y'),
                'total_quotes' => $monthlyQuotes->count(),
                'total_value' => $monthlyQuotes->sum('total_ttc'),
                'accepted_quotes' => $monthlyQuotes->where('status', 'accepte')->count(),
                'accepted_value' => $monthlyQuotes->where('status', 'accepte')->sum('total_ttc')
            ];
        }

        return $evolution;
    }

    /**
     * Helper: Calculate average payment delay for client.
     */
    private function getAveragePaymentDelay(Client $client): float
    {
        // Ici on calculerait le délai moyen de paiement
        // basé sur les dates d'acceptation vs dates de paiement
        // Pour le moment, on retourne le délai configuré
        return $client->payment_days ?? 30;
    }

    /**
     * Generate client report.
     */
    public function generateReport(Client $client, Request $request)
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'format' => 'required|in:pdf,excel'
        ]);

        // Rediriger vers le contrôleur PDF pour la génération
        return redirect()->route('pdf.client-statement', array_merge($validated, [
            'client_id' => $client->id
        ]));
    }
}