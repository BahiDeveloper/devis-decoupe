<?php

namespace App\Http\Controllers;

use App\Models\Quote;
use App\Models\Client;
use App\Models\Material;
use App\Models\DxfFile;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Illuminate\Support\Collection;

class SearchController extends Controller
{
    /**
     * Display the main search page.
     */
    public function index(Request $request): View
    {
        $query = $request->input('q');
        $filters = $request->only(['type', 'date_from', 'date_to', 'status']);
        
        $results = [];
        $totalResults = 0;

        if ($query && strlen($query) >= 2) {
            $results = $this->performGlobalSearch($query, $filters);
            $totalResults = collect($results)->sum(fn($category) => count($category['items']));
        }

        // Recherches récentes (simulé)
        $recentSearches = $this->getRecentSearches();

        // Suggestions populaires
        $popularSearches = $this->getPopularSearches();

        return view('search.index', compact(
            'query', 'results', 'totalResults', 'recentSearches', 'popularSearches', 'filters'
        ));
    }

    /**
     * Global search API endpoint.
     */
    public function global(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => 'required|string|min:2|max:100',
            'type' => 'nullable|in:quotes,clients,materials,files,all',
            'limit' => 'nullable|integer|min:1|max:50'
        ]);

        $query = $validated['q'];
        $type = $validated['type'] ?? 'all';
        $limit = $validated['limit'] ?? 10;

        try {
            $results = $this->performGlobalSearch($query, ['type' => $type], $limit);

            return response()->json([
                'success' => true,
                'query' => $query,
                'results' => $results,
                'total' => collect($results)->sum(fn($category) => count($category['items']))
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la recherche: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get search suggestions for autocomplete.
     */
    public function suggestions(Request $request): JsonResponse
    {
        $query = $request->input('q');
        
        if (!$query || strlen($query) < 2) {
            return response()->json([]);
        }

        $suggestions = [];

        // Suggestions de devis
        $quotes = Quote::where('quote_number', 'like', "%{$query}%")
            ->with('client')
            ->limit(5)
            ->get()
            ->map(function ($quote) {
                return [
                    'type' => 'quote',
                    'text' => $quote->quote_number,
                    'description' => $quote->client->company_name,
                    'url' => route('quotes.show', $quote)
                ];
            });

        // Suggestions de clients
        $clients = Client::where('company_name', 'like', "%{$query}%")
            ->orWhere('contact_name', 'like', "%{$query}%")
            ->limit(5)
            ->get()
            ->map(function ($client) {
                return [
                    'type' => 'client',
                    'text' => $client->company_name,
                    'description' => $client->contact_name,
                    'url' => route('clients.show', $client)
                ];
            });

        // Suggestions de matériaux
        $materials = Material::where('name', 'like', "%{$query}%")
            ->limit(3)
            ->get()
            ->map(function ($material) {
                return [
                    'type' => 'material',
                    'text' => $material->name,
                    'description' => 'Matériau',
                    'url' => route('materials.show', $material)
                ];
            });

        $suggestions = $quotes->concat($clients)->concat($materials);

        return response()->json($suggestions->take(10));
    }

    /**
     * Advanced search with multiple criteria.
     */
    public function advanced(Request $request): View
    {
        $filters = $request->validate([
            'quote_number' => 'nullable|string',
            'client_name' => 'nullable|string',
            'material_name' => 'nullable|string',
            'status' => 'nullable|array',
            'status.*' => 'string',
            'amount_from' => 'nullable|numeric|min:0',
            'amount_to' => 'nullable|numeric|min:0',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'user_id' => 'nullable|exists:users,id',
            'has_dxf' => 'nullable|boolean',
            'sort_by' => 'nullable|in:date,amount,client',
            'sort_direction' => 'nullable|in:asc,desc'
        ]);

        $results = $this->performAdvancedSearch($filters);

        return view('search.advanced', compact('filters', 'results'));
    }

    /**
     * Search within quotes specifically.
     */
    public function searchQuotes(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => 'required|string|min:2',
            'status' => 'nullable|string',
            'client_id' => 'nullable|exists:clients,id',
            'limit' => 'nullable|integer|min:1|max:50'
        ]);

        $query = Quote::with(['client', 'user'])
            ->search($validated['q']);

        if (isset($validated['status'])) {
            $query->byStatus($validated['status']);
        }

        if (isset($validated['client_id'])) {
            $query->where('client_id', $validated['client_id']);
        }

        $quotes = $query->limit($validated['limit'] ?? 20)->get();

        $results = $quotes->map(function ($quote) {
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

        return response()->json([
            'success' => true,
            'results' => $results,
            'count' => $quotes->count()
        ]);
    }

    /**
     * Search within clients specifically.
     */
    public function searchClients(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => 'required|string|min:2',
            'client_type' => 'nullable|string',
            'city' => 'nullable|string',
            'active' => 'nullable|boolean',
            'limit' => 'nullable|integer|min:1|max:50'
        ]);

        $query = Client::search($validated['q']);

        if (isset($validated['client_type'])) {
            $query->byType($validated['client_type']);
        }

        if (isset($validated['city'])) {
            $query->byCity($validated['city']);
        }

        if (isset($validated['active'])) {
            if ($validated['active']) {
                $query->active();
            } else {
                $query->where('active', false);
            }
        }

        $clients = $query->limit($validated['limit'] ?? 20)->get();

        $results = $clients->map(function ($client) {
            return [
                'id' => $client->id,
                'client_code' => $client->client_code,
                'company_name' => $client->company_name,
                'contact_name' => $client->contact_name,
                'email' => $client->email,
                'client_type' => $client->client_type_label,
                'city' => $client->city,
                'quotes_count' => $client->quotes()->count(),
                'url' => route('clients.show', $client)
            ];
        });

        return response()->json([
            'success' => true,
            'results' => $results,
            'count' => $clients->count()
        ]);
    }

    /**
     * Search filters for specific entities.
     */
    public function getSearchFilters(string $type): JsonResponse
    {
        $filters = [];

        switch ($type) {
            case 'quotes':
                $filters = [
                    'statuses' => [
                        'brouillon' => 'Brouillon',
                        'provisoire' => 'Provisoire',
                        'definitif' => 'Définitif',
                        'envoye' => 'Envoyé',
                        'accepte' => 'Accepté',
                        'refuse' => 'Refusé'
                    ],
                    'users' => \App\Models\User::pluck('name', 'id'),
                    'clients' => Client::active()->pluck('company_name', 'id')->take(100)
                ];
                break;

            case 'clients':
                $filters = [
                    'types' => [
                        'particulier' => 'Particulier',
                        'entreprise' => 'Entreprise',
                        'administration' => 'Administration'
                    ],
                    'cities' => Client::distinct('city')
                        ->whereNotNull('city')
                        ->orderBy('city')
                        ->pluck('city')
                ];
                break;

            case 'materials':
                $filters = [
                    'active_only' => true
                ];
                break;
        }

        return response()->json([
            'success' => true,
            'filters' => $filters
        ]);
    }

    /**
     * Save search for user.
     */
    public function saveSearch(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'query' => 'required|string',
            'filters' => 'nullable|array',
            'type' => 'required|in:quotes,clients,materials,global'
        ]);

        try {
            // Ici on sauvegarderait la recherche pour l'utilisateur
            // SavedSearch::create([
            //     'user_id' => auth()->id(),
            //     'name' => $validated['name'],
            //     'query' => $validated['query'],
            //     'filters' => $validated['filters'],
            //     'type' => $validated['type']
            // ]);

            return response()->json([
                'success' => true,
                'message' => 'Recherche sauvegardée avec succès.'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la sauvegarde: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Perform global search across all entities.
     */
    private function performGlobalSearch(string $query, array $filters = [], int $limit = 10): array
    {
        $results = [];
        $searchType = $filters['type'] ?? 'all';

        // Recherche dans les devis
        if (in_array($searchType, ['all', 'quotes'])) {
            $quotes = Quote::with(['client', 'user'])
                ->search($query)
                ->limit($limit)
                ->get();

            $results['quotes'] = [
                'label' => 'Devis',
                'count' => $quotes->count(),
                'items' => $quotes->map(function ($quote) {
                    return [
                        'id' => $quote->id,
                        'title' => $quote->quote_number,
                        'subtitle' => $quote->client->company_name,
                        'description' => $quote->status_label . ' - ' . $quote->formatted_total,
                        'date' => $quote->created_at->format('d/m/Y'),
                        'url' => route('quotes.show', $quote),
                        'type' => 'quote'
                    ];
                })->toArray()
            ];
        }

        // Recherche dans les clients
        if (in_array($searchType, ['all', 'clients'])) {
            $clients = Client::search($query)
                ->limit($limit)
                ->get();

            $results['clients'] = [
                'label' => 'Clients',
                'count' => $clients->count(),
                'items' => $clients->map(function ($client) {
                    return [
                        'id' => $client->id,
                        'title' => $client->company_name,
                        'subtitle' => $client->contact_name,
                        'description' => $client->client_type_label . ($client->city ? " - {$client->city}" : ''),
                        'date' => $client->created_at->format('d/m/Y'),
                        'url' => route('clients.show', $client),
                        'type' => 'client'
                    ];
                })->toArray()
            ];
        }

        // Recherche dans les matériaux
        if (in_array($searchType, ['all', 'materials'])) {
            $materials = Material::search($query)
                ->limit($limit)
                ->get();

            $results['materials'] = [
                'label' => 'Matériaux',
                'count' => $materials->count(),
                'items' => $materials->map(function ($material) {
                    return [
                        'id' => $material->id,
                        'title' => $material->name,
                        'subtitle' => 'Matériau',
                        'description' => $material->description ?: 'Matériau de découpe laser',
                        'date' => $material->created_at->format('d/m/Y'),
                        'url' => route('materials.show', $material),
                        'type' => 'material'
                    ];
                })->toArray()
            ];
        }

        // Recherche dans les fichiers DXF
        if (in_array($searchType, ['all', 'files'])) {
            $files = DxfFile::with(['quote.client'])
                ->search($query)
                ->limit($limit)
                ->get();

            $results['files'] = [
                'label' => 'Fichiers DXF',
                'count' => $files->count(),
                'items' => $files->map(function ($file) {
                    return [
                        'id' => $file->id,
                        'title' => $file->original_name,
                        'subtitle' => $file->quote->quote_number,
                        'description' => $file->status_label . ' - ' . $file->formatted_size,
                        'date' => $file->uploaded_at->format('d/m/Y'),
                        'url' => route('dxf-files.show', $file),
                        'type' => 'file'
                    ];
                })->toArray()
            ];
        }

        return $results;
    }

    /**
     * Perform advanced search with multiple criteria.
     */
    private function performAdvancedSearch(array $filters): Collection
    {
        $query = Quote::with(['client', 'user', 'lines.material']);

        // Filtres de base
        if (!empty($filters['quote_number'])) {
            $query->where('quote_number', 'like', "%{$filters['quote_number']}%");
        }

        if (!empty($filters['client_name'])) {
            $query->whereHas('client', function ($q) use ($filters) {
                $q->where('company_name', 'like', "%{$filters['client_name']}%")
                  ->orWhere('contact_name', 'like', "%{$filters['client_name']}%");
            });
        }

        if (!empty($filters['material_name'])) {
            $query->whereHas('lines.material', function ($q) use ($filters) {
                $q->where('name', 'like', "%{$filters['material_name']}%");
            });
        }

        if (!empty($filters['status'])) {
            $query->whereIn('status', $filters['status']);
        }

        if (!empty($filters['amount_from'])) {
            $query->where('total_ttc', '>=', $filters['amount_from']);
        }

        if (!empty($filters['amount_to'])) {
            $query->where('total_ttc', '<=', $filters['amount_to']);
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        if (isset($filters['has_dxf'])) {
            if ($filters['has_dxf']) {
                $query->has('dxfFiles');
            } else {
                $query->doesntHave('dxfFiles');
            }
        }

        // Tri
        $sortBy = $filters['sort_by'] ?? 'date';
        $sortDirection = $filters['sort_direction'] ?? 'desc';

        switch ($sortBy) {
            case 'amount':
                $query->orderBy('total_ttc', $sortDirection);
                break;
            case 'client':
                $query->join('clients', 'quotes.client_id', '=', 'clients.id')
                      ->orderBy('clients.company_name', $sortDirection);
                break;
            default:
                $query->orderBy('created_at', $sortDirection);
        }

        return $query->paginate(20);
    }

    /**
     * Get recent searches for user.
     */
    private function getRecentSearches(): array
    {
        // Ici on récupérerait les recherches récentes de l'utilisateur
        return [
            'client ABC',
            'devis 2024',
            'inox 304',
            'provisoire'
        ];
    }

    /**
     * Get popular search terms.
     */
    private function getPopularSearches(): array
    {
        // Ici on analyserait les recherches populaires
        return [
            'devis en cours',
            'clients actifs',
            'acier noir',
            'découpe urgente'
        ];
    }

    /**
     * Export search results.
     */
    public function exportResults(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'query' => 'required|string',
            'type' => 'required|string',
            'format' => 'required|in:excel,csv,pdf'
        ]);

        try {
            // Ici on implémenterait l'export des résultats
            // return Excel::download(new SearchResultsExport($validated), "search_results.{$validated['format']}");

            return response()->json([
                'success' => true,
                'message' => 'Export en cours de traitement...'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'export: ' . $e->getMessage()
            ], 500);
        }
    }
}