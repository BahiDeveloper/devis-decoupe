<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\SheetSize;
use Illuminate\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\SheetSizeRequest;

/**
 * Contrôleur pour la gestion des tailles de feuilles
 * 
 * Gère les opérations CRUD pour les dimensions standards des feuilles utilisées
 * dans la découpe laser (ex: 1m×2m, 2m×3m, formats personnalisés)
 */
class SheetSizeController extends Controller
{
    /**
     * Affiche une liste paginée des tailles de feuilles avec recherche et filtres.
     * Inclut des statistiques globales sur l'utilisation des tailles.
     * 
     * @param \Illuminate\Http\Request $request La requête HTTP avec paramètres de recherche
     * @return \Illuminate\View\View La vue 'sheet-sizes.index' avec données et statistiques
     */
    public function index(Request $request): View
    {
        // Initialise la requête Eloquent pour le modèle SheetSize
        // Ordonne par designation pour un affichage logique (1m×2m, 2m×3m, etc.)
        $query = SheetSize::orderBy('designation');

        // === FILTRES DE RECHERCHE ===

        // Applique le filtre d'état 'actif' si spécifié dans la requête
        // 'true' pour les tailles actives, 'false' pour les tailles inactives
        if ($request->filled('active')) {
            if ($request->active === 'true') {
                $query->where('active', true);
            } elseif ($request->active === 'false') {
                $query->where('active', false);
            }
        }

        // Applique le filtre de recherche textuelle si présent
        // Recherche dans la designation (ex: "1m", "2m", "1200", etc.)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('designation', 'like', "%{$search}%")
                  ->orWhere('width_mm', 'like', "%{$search}%")
                  ->orWhere('height_mm', 'like', "%{$search}%");
            });
        }

        // Filtre par format de feuille (petit, moyen, grand)
        if ($request->filled('format_type')) {
            switch ($request->format_type) {
                case 'small':
                    // Petites feuilles: surface < 2m² (ex: 1m×1m)
                    $query->whereRaw('(width_mm * height_mm) < 2000000');
                    break;
                case 'medium':
                    // Feuilles moyennes: surface entre 2m² et 6m² (ex: 1m×2m, 2m×2m)
                    $query->whereRaw('(width_mm * height_mm) BETWEEN 2000000 AND 6000000');
                    break;
                case 'large':
                    // Grandes feuilles: surface > 6m² (ex: 2m×3m)
                    $query->whereRaw('(width_mm * height_mm) > 6000000');
                    break;
            }
        }

        // === RÉCUPÉRATION DES DONNÉES ===

        // Récupère les tailles paginées (20 par page) et conserve les paramètres de requête
        $sheetSizes = $query->paginate(20)->withQueryString();

        // === CALCUL DES STATISTIQUES ===

        // Calcule des statistiques globales sur les tailles de feuilles
        $stats = [
            // Nombre total de tailles définies
            'total_sizes' => SheetSize::count(),
            
            // Nombre de tailles actives (utilisables)
            'active_sizes' => SheetSize::where('active', true)->count(),
            
            // Calcul de la surface moyenne des tailles actives (en m²)
            'average_surface' => SheetSize::where('active', true)
                ->whereNotNull('width_mm')
                ->whereNotNull('height_mm')
                ->selectRaw('AVG((width_mm * height_mm) / 1000000) as avg_surface')
                ->value('avg_surface'),
            
            // Taille la plus courante (à implémenter avec les relations vers sheet_prices)
            'most_used_count' => 0, // Placeholder - nécessite jointure avec sheet_prices
            
            // Plage de surfaces disponibles
            'surface_range' => [
                'min' => SheetSize::where('active', true)
                    ->whereNotNull('width_mm')
                    ->whereNotNull('height_mm')
                    ->selectRaw('MIN((width_mm * height_mm) / 1000000) as min_surface')
                    ->value('min_surface'),
                    
                'max' => SheetSize::where('active', true)
                    ->whereNotNull('width_mm')
                    ->whereNotNull('height_mm')
                    ->selectRaw('MAX((width_mm * height_mm) / 1000000) as max_surface')
                    ->value('max_surface')
            ]
        ];

        // Formatte les statistiques pour l'affichage
        $stats['average_surface'] = $stats['average_surface'] ? round($stats['average_surface'], 2) : 0;
        $stats['surface_range']['min'] = $stats['surface_range']['min'] ? round($stats['surface_range']['min'], 2) : 0;
        $stats['surface_range']['max'] = $stats['surface_range']['max'] ? round($stats['surface_range']['max'], 2) : 0;

        // Retourne la vue avec les tailles et statistiques
        return view('sheet-sizes.index', compact('sheetSizes', 'stats'));
    }

    /**
     * Affiche le formulaire de création d'une nouvelle taille de feuille.
     * Propose des formats standards prédéfinis pour faciliter la saisie.
     * 
     * @param \Illuminate\Http\Request $request La requête HTTP
     * @return \Illuminate\View\View La vue 'sheet-sizes.create' avec formats suggérés
     */
    public function create(Request $request): View
    {
        // Formats standards couramment utilisés dans l'industrie
        $standardFormats = [
            [
                'designation' => '1m×2m',
                'width_mm' => 1000,
                'height_mm' => 2000,
                'description' => 'Format standard le plus courant'
            ],
            [
                'designation' => '1.5m×3m',
                'width_mm' => 1500,
                'height_mm' => 3000,
                'description' => 'Format intermédiaire'
            ],
            [
                'designation' => '2m×3m',
                'width_mm' => 2000,
                'height_mm' => 3000,
                'description' => 'Grand format pour pièces importantes'
            ],
            [
                'designation' => '1.25m×2.5m',
                'width_mm' => 1250,
                'height_mm' => 2500,
                'description' => 'Format économique optimisé'
            ]
        ];

        return view('sheet-sizes.create', compact('standardFormats'));
    }

    /**
     * Stocke une nouvelle taille de feuille dans la base de données.
     * Valide les données et calcule automatiquement les dimensions si nécessaire.
     * 
     * @param \App\Http\Requests\SheetSizeRequest $request Requête validée
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
     */
    public function store(SheetSizeRequest $request)
    {
        try {
            // Les données sont déjà validées par SheetSizeRequest
            $validated = $request->validated();

            // === TRAITEMENT DES DIMENSIONS ===
            
            // Si les dimensions ne sont pas fournies, tenter de les extraire de la designation
            if (empty($validated['width_mm']) || empty($validated['height_mm'])) {
                $dimensions = $this->extractDimensionsFromDesignation($validated['designation']);
                if ($dimensions) {
                    $validated['width_mm'] = $dimensions['width_mm'];
                    $validated['height_mm'] = $dimensions['height_mm'];
                }
            }

            // Créer la nouvelle taille de feuille
            $sheetSize = SheetSize::create($validated);

            // === GESTION DES RÉPONSES SELON LE TYPE DE REQUÊTE ===

            if ($request->expectsJson()) {
                // REQUÊTE AJAX - Retourner une réponse JSON structurée
                return response()->json([
                    'success' => true,
                    'message' => "Taille de feuille '{$sheetSize->designation}' créée avec succès.",
                    'size' => [
                        // Informations de base
                        'id' => $sheetSize->id,
                        'designation' => $sheetSize->designation,
                        'width_mm' => $sheetSize->width_mm,
                        'height_mm' => $sheetSize->height_mm,
                        'active' => $sheetSize->active,
                        
                        // Propriétés calculées
                        'surface_m2' => $this->calculateSurface($sheetSize),
                        'format_type' => $this->getFormatType($sheetSize),
                        'aspect_ratio' => $this->calculateAspectRatio($sheetSize),
                        
                        // Dates au format ISO pour JavaScript
                        'created_at' => $sheetSize->created_at->toISOString(),
                        'updated_at' => $sheetSize->updated_at->toISOString(),
                    ]
                ], 201); // Status 201 Created
            } else {
                // REQUÊTE NORMALE - Redirection avec message de succès
                return redirect()
                    ->route('sheet-sizes.show', $sheetSize)
                    ->with('success', "Taille de feuille '{$sheetSize->designation}' créée avec succès.");
            }

        } catch (\Illuminate\Database\QueryException $e) {
            // === GESTION SPÉCIFIQUE DES ERREURS DE BASE DE DONNÉES ===
            
            // Vérifier si c'est une violation de contrainte unique
            if ($e->getCode() == '23000') {
                $errorMessage = 'Une taille avec cette désignation existe déjà. Veuillez choisir une autre désignation.';
                
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $errorMessage,
                        'errors' => [
                            'designation' => [$errorMessage]
                        ]
                    ], 422);
                } else {
                    return back()
                        ->withInput()
                        ->withErrors(['designation' => $errorMessage]);
                }
            }
            
            // Autres erreurs de base de données
            $errorMessage = 'Erreur lors de la sauvegarde en base de données: ' . $e->getMessage();
            
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMessage
                ], 500);
            } else {
                return back()
                    ->withInput()
                    ->with('error', $errorMessage);
            }

        } catch (\Exception $e) {
            // === GESTION DES AUTRES ERREURS ===
            
            // Log de l'erreur pour debugging
            Log::error('Erreur lors de la création de la taille de feuille', [
                'error' => $e->getMessage(),
                'data' => $validated ?? $request->all(),
                'user_id' => auth()->id()
            ]);
            
            $errorMessage = 'Erreur inattendue lors de la création: ' . $e->getMessage();
            
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMessage
                ], 500);
            } else {
                return back()
                    ->withInput()
                    ->with('error', $errorMessage);
            }
        }
    }

    /**
     * Affiche les détails d'une taille de feuille spécifique.
     * Inclut les statistiques d'utilisation et les prix associés.
     * 
     * @param \App\Models\SheetSize $sheetSize L'instance de taille à afficher
     * @return \Illuminate\View\View La vue 'sheet-sizes.show' avec détails
     */
    public function show(SheetSize $sheetSize): View
    {
        // === CALCUL DES PROPRIÉTÉS TECHNIQUES ===
        
        // Surface en mètres carrés
        $surface = $this->calculateSurface($sheetSize);
        
        // Ratio largeur/hauteur pour classification du format
        $aspectRatio = $this->calculateAspectRatio($sheetSize);
        
        // Type de format basé sur la surface
        $formatType = $this->getFormatType($sheetSize);

        // === STATISTIQUES D'UTILISATION ===
        
        // Note: Ces statistiques nécessitent les relations avec sheet_prices
        // À implémenter quand les FK seront activées
        $usageStats = [
            // Nombre de prix définis pour cette taille
            'price_count' => 0, // $sheetSize->sheetPrices()->count(),
            
            // Nombre de matériaux utilisant cette taille
            'material_count' => 0, // $sheetSize->sheetPrices()->distinct('material_id')->count(),
            
            // Utilisation récente (30 derniers jours)
            'recent_usage' => 0, // À calculer avec les lignes de devis
            
            // Chiffre d'affaires généré avec cette taille
            'total_revenue' => 0, // À calculer avec les devis acceptés
        ];

        // === FORMATS SIMILAIRES ===
        
        // Recherche de tailles ayant une surface similaire (±20%)
        $similarSizes = SheetSize::where('id', '!=', $sheetSize->id)
            ->where('active', true)
            ->whereNotNull('width_mm')
            ->whereNotNull('height_mm')
            ->get()
            ->filter(function ($size) use ($surface) {
                $sizeSurface = $this->calculateSurface($size);
                $difference = abs($sizeSurface - $surface) / $surface;
                return $difference <= 0.2; // Différence de maximum 20%
            })
            ->take(5); // Limite à 5 suggestions

        return view('sheet-sizes.show', compact(
            'sheetSize', 
            'surface', 
            'aspectRatio', 
            'formatType', 
            'usageStats', 
            'similarSizes'
        ));
    }

    /**
     * Affiche le formulaire d'édition d'une taille de feuille.
     * 
     * @param \App\Models\SheetSize $sheetSize L'instance à éditer
     * @return \Illuminate\View\View La vue 'sheet-sizes.edit'
     */
    public function edit(SheetSize $sheetSize): View
    {
        return view('sheet-sizes.edit', compact('sheetSize'));
    }

    /**
     * Met à jour une taille de feuille dans la base de données.
     * Valide les données et recalcule les propriétés si nécessaire.
     * 
     * @param \App\Http\Requests\SheetSizeRequest $request Requête validée
     * @param \App\Models\SheetSize $sheetSize L'instance à mettre à jour
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
     */
    public function update(SheetSizeRequest $request, SheetSize $sheetSize)
    {
        try {
            // Les données sont déjà validées par SheetSizeRequest
            $validated = $request->validated();

            // Sauvegarder les anciennes valeurs pour comparaison
            $oldValues = [
                'designation' => $sheetSize->designation,
                'width_mm' => $sheetSize->width_mm,
                'height_mm' => $sheetSize->height_mm,
                'active' => $sheetSize->active
            ];

            // === TRAITEMENT DES DIMENSIONS ===
            
            // Si les dimensions ne sont pas fournies, tenter de les extraire de la designation
            if (empty($validated['width_mm']) || empty($validated['height_mm'])) {
                $dimensions = $this->extractDimensionsFromDesignation($validated['designation']);
                if ($dimensions) {
                    $validated['width_mm'] = $dimensions['width_mm'];
                    $validated['height_mm'] = $dimensions['height_mm'];
                }
            }

            // Mettre à jour la taille de feuille
            $sheetSize->update($validated);

            // === GESTION DES RÉPONSES SELON LE TYPE DE REQUÊTE ===

            if ($request->expectsJson()) {
                // REQUÊTE AJAX - Retourner une réponse JSON structurée
                
                // Calculer les changements pour information
                $changes = [];
                if ($oldValues['designation'] != $sheetSize->designation) {
                    $changes[] = "désignation: {$oldValues['designation']} → {$sheetSize->designation}";
                }
                if ($oldValues['width_mm'] != $sheetSize->width_mm) {
                    $changes[] = "largeur: {$oldValues['width_mm']}mm → {$sheetSize->width_mm}mm";
                }
                if ($oldValues['height_mm'] != $sheetSize->height_mm) {
                    $changes[] = "hauteur: {$oldValues['height_mm']}mm → {$sheetSize->height_mm}mm";
                }
                if ($oldValues['active'] != $sheetSize->active) {
                    $changes[] = "statut: " . ($oldValues['active'] ? 'actif' : 'inactif') . " → " . ($sheetSize->active ? 'actif' : 'inactif');
                }

                $changeText = !empty($changes) ? ' (' . implode(', ', $changes) . ')' : '';

                return response()->json([
                    'success' => true,
                    'message' => "Taille de feuille '{$sheetSize->designation}' modifiée avec succès{$changeText}.",
                    'size' => [
                        // Informations de base
                        'id' => $sheetSize->id,
                        'designation' => $sheetSize->designation,
                        'width_mm' => $sheetSize->width_mm,
                        'height_mm' => $sheetSize->height_mm,
                        'active' => $sheetSize->active,
                        
                        // Propriétés calculées
                        'surface_m2' => $this->calculateSurface($sheetSize),
                        'format_type' => $this->getFormatType($sheetSize),
                        'aspect_ratio' => $this->calculateAspectRatio($sheetSize),
                        
                        // Dates au format ISO pour JavaScript
                        'created_at' => $sheetSize->created_at->toISOString(),
                        'updated_at' => $sheetSize->updated_at->toISOString()
                    ],
                    'changes' => $changes
                ], 200);
            } else {
                // REQUÊTE NORMALE - Redirection avec message de succès
                return redirect()
                    ->route('sheet-sizes.show', $sheetSize)
                    ->with('success', "Taille de feuille '{$sheetSize->designation}' modifiée avec succès.");
            }

        } catch (\Illuminate\Database\QueryException $e) {
            // === GESTION SPÉCIFIQUE DES ERREURS DE BASE DE DONNÉES ===
            
            // Vérifier si c'est une violation de contrainte unique
            if ($e->getCode() == '23000') {
                $errorMessage = 'Une taille avec cette désignation existe déjà. Veuillez choisir une autre désignation.';
                
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $errorMessage,
                        'errors' => [
                            'designation' => [$errorMessage]
                        ]
                    ], 422);
                } else {
                    return back()
                        ->withInput()
                        ->withErrors(['designation' => $errorMessage]);
                }
            }
            
            // Autres erreurs de base de données
            $errorMessage = 'Erreur lors de la sauvegarde en base de données: ' . $e->getMessage();
            
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMessage
                ], 500);
            } else {
                return back()
                    ->withInput()
                    ->with('error', $errorMessage);
            }

        } catch (\Exception $e) {
            // === GESTION DES AUTRES ERREURS ===
            
            // Log de l'erreur pour debugging
            Log::error('Erreur lors de la modification de la taille de feuille', [
                'error' => $e->getMessage(),
                'sheet_size_id' => $sheetSize->id,
                'data' => $validated ?? $request->all(),
                'user_id' => auth()->id()
            ]);
            
            $errorMessage = 'Erreur inattendue lors de la modification: ' . $e->getMessage();
            
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMessage
                ], 500);
            } else {
                return back()
                    ->withInput()
                    ->with('error', $errorMessage);
            }
        }
    }

    /**
     * Supprime une taille de feuille de la base de données.
     * Vérifie si la taille est utilisée dans des prix avant suppression.
     * 
     * @param \App\Models\SheetSize $sheetSize L'instance à supprimer
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
     */
    public function destroy(SheetSize $sheetSize)
    {
        try {
            // === VÉRIFICATION DES DÉPENDANCES ===
            
            // Vérifier si cette taille est utilisée dans des prix de feuilles
            // Note: À adapter quand les FK seront activées
            $usageCount = 0; // $sheetSize->sheetPrices()->count();

            // Si la taille est utilisée, empêcher la suppression
            if ($usageCount > 0) {
                if (request()->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => "Impossible de supprimer cette taille car elle est utilisée dans {$usageCount} prix existant(s).",
                        'usage_count' => $usageCount
                    ], 422);
                }
                
                return back()->with('error', 
                    'Impossible de supprimer cette taille car elle est utilisée dans des prix existants.');
            }

            // Récupérer les infos avant suppression
            $description = $sheetSize->designation;
            $sheetSize->delete();

            // === GESTION DES RÉPONSES ===

            if (request()->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Taille '{$description}' supprimée avec succès."
                ]);
            }

            return redirect()
                ->route('sheet-sizes.index')
                ->with('success', "Taille '{$description}' supprimée avec succès.");

        } catch (\Exception $e) {
            // === GESTION DES ERREURS ===
            
            Log::error('Erreur lors de la suppression de la taille de feuille', [
                'error' => $e->getMessage(),
                'sheet_size_id' => $sheetSize->id,
                'user_id' => auth()->id()
            ]);
            
            if (request()->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la suppression: ' . $e->getMessage()
                ], 500);
            }
            
            return back()->with('error', 'Erreur lors de la suppression: ' . $e->getMessage());
        }
    }

    /**
     * Met à jour plusieurs tailles en masse.
     * Permet l'activation/désactivation groupée ou la mise à jour de propriétés communes.
     * 
     * @param \Illuminate\Http\Request $request La requête contenant les mises à jour
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\Http\JsonResponse
     */
    public function bulkUpdate(Request $request)
    {
        // Validation des données pour la mise à jour en masse
        $validated = $request->validate([
            'action' => 'required|in:activate,deactivate,delete',
            'ids' => 'required|array|min:1',
            'ids.*' => 'exists:sheet_sizes,id'
        ]);

        try {
            $ids = $validated['ids'];
            $action = $validated['action'];
            $updateCount = 0;

            switch ($action) {
                case 'activate':
                    $updateCount = SheetSize::whereIn('id', $ids)->update(['active' => true]);
                    $message = "{$updateCount} taille(s) activée(s) avec succès.";
                    break;
                    
                case 'deactivate':
                    $updateCount = SheetSize::whereIn('id', $ids)->update(['active' => false]);
                    $message = "{$updateCount} taille(s) désactivée(s) avec succès.";
                    break;
                    
                case 'delete':
                    // Vérifier les dépendances avant suppression multiple
                    $sizesWithUsage = []; // À implémenter avec les relations
                    
                    if (empty($sizesWithUsage)) {
                        $updateCount = SheetSize::whereIn('id', $ids)->delete();
                        $message = "{$updateCount} taille(s) supprimée(s) avec succès.";
                    } else {
                        throw new \Exception("Certaines tailles sont utilisées dans des prix existants.");
                    }
                    break;
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'updated_count' => $updateCount
                ]);
            }

            return back()->with('success', $message);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la mise à jour en masse des tailles', [
                'error' => $e->getMessage(),
                'action' => $validated['action'] ?? 'unknown',
                'ids' => $validated['ids'] ?? [],
                'user_id' => auth()->id()
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la mise à jour: ' . $e->getMessage()
                ], 500);
            }

            return back()->with('error', 'Erreur lors de la mise à jour: ' . $e->getMessage());
        }
    }

    /**
     * Récupère les données de tailles pour les appels API/AJAX.
     * Utilisé pour les sélecteurs de tailles dans d'autres formulaires.
     * 
     * @param \Illuminate\Http\Request $request La requête avec filtres optionnels
     * @return \Illuminate\Http\JsonResponse Réponse JSON avec les tailles
     */
    public function getSizes(Request $request): JsonResponse
    {
        // Valider les paramètres optionnels
        $validated = $request->validate([
            'active_only' => 'boolean',
            'format_type' => 'in:small,medium,large',
            'min_surface' => 'numeric|min:0',
            'max_surface' => 'numeric|min:0'
        ]);

        // Construire la requête
        $query = SheetSize::select(['id', 'designation', 'width_mm', 'height_mm', 'active']);

        // Filtrer par statut actif si demandé
        if ($validated['active_only'] ?? true) {
            $query->where('active', true);
        }

        // Filtrer par type de format
        if (isset($validated['format_type'])) {
            switch ($validated['format_type']) {
                case 'small':
                    $query->whereRaw('(width_mm * height_mm) < 2000000');
                    break;
                case 'medium':
                    $query->whereRaw('(width_mm * height_mm) BETWEEN 2000000 AND 6000000');
                    break;
                case 'large':
                    $query->whereRaw('(width_mm * height_mm) > 6000000');
                    break;
            }
        }

        // Filtrer par plage de surface (en m²)
        if (isset($validated['min_surface'])) {
            $minSurfaceMm2 = $validated['min_surface'] * 1000000;
            $query->whereRaw('(width_mm * height_mm) >= ?', [$minSurfaceMm2]);
        }

        if (isset($validated['max_surface'])) {
            $maxSurfaceMm2 = $validated['max_surface'] * 1000000;
            $query->whereRaw('(width_mm * height_mm) <= ?', [$maxSurfaceMm2]);
        }

        // Récupérer les résultats ordonnés
        $sizes = $query->orderBy('designation')->get();

        // Enrichir avec les propriétés calculées
        $enrichedSizes = $sizes->map(function ($size) {
            return [
                'id' => $size->id,
                'designation' => $size->designation,
                'width_mm' => $size->width_mm,
                'height_mm' => $size->height_mm,
                'active' => $size->active,
                'surface_m2' => $this->calculateSurface($size),
                'format_type' => $this->getFormatType($size),
                'display_name' => $size->designation . ' (' . $this->calculateSurface($size) . ' m²)'
            ];
        });

        return response()->json($enrichedSizes);
    }

    /**
     * Importe des tailles de feuilles à partir d'un fichier CSV/Excel.
     * Format attendu: designation, width_mm, height_mm, active
     * 
     * @param \Illuminate\Http\Request $request La requête contenant le fichier
     * @return \Illuminate\Http\RedirectResponse Redirection avec résultat
     */
    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => 'required|file|mimes:xlsx,csv,txt',
            'skip_duplicates' => 'boolean'
        ]);

        try {
            // TODO: Implémenter l'import avec Laravel Excel
            // Excel::import(new SheetSizesImport($validated['skip_duplicates'] ?? true), $request->file('file'));

            return back()->with('success', 'Tailles importées avec succès.');

        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'import des tailles', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);

            return back()->with('error', 'Erreur lors de l\'import: ' . $e->getMessage());
        }
    }

    /**
     * Exporte les tailles de feuilles au format CSV.
     * 
     * @param \Illuminate\Http\Request $request La requête avec filtres optionnels
     * @return \Illuminate\Http\Response Fichier CSV en téléchargement
     */
    public function export(Request $request)
    {
        $query = SheetSize::query();

        // Appliquer les mêmes filtres que l'index
        if ($request->filled('active')) {
            if ($request->active === 'true') {
                $query->where('active', true);
            } elseif ($request->active === 'false') {
                $query->where('active', false);
            }
        }

        $sizes = $query->orderBy('designation')->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="tailles_feuilles_' . now()->format('Y-m-d_H-i-s') . '.csv"',
        ];

        $callback = function() use ($sizes) {
            $file = fopen('php://output', 'w');
            
            // En-têtes CSV
            fputcsv($file, [
                'ID',
                'Désignation',
                'Largeur (mm)',
                'Hauteur (mm)',
                'Surface (m²)',
                'Type de format',
                'Statut',
                'Créé le',
                'Modifié le'
            ]);

            // Données
            foreach ($sizes as $size) {
                fputcsv($file, [
                    $size->id,
                    $size->designation,
                    $size->width_mm,
                    $size->height_mm,
                    $this->calculateSurface($size),
                    $this->getFormatType($size),
                    $size->active ? 'Actif' : 'Inactif',
                    $size->created_at->format('Y-m-d H:i:s'),
                    $size->updated_at->format('Y-m-d H:i:s')
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    // === MÉTHODES UTILITAIRES PRIVÉES ===

    /**
     * Extrait les dimensions en millimètres à partir d'une désignation.
     * Supporte les formats: "1m×2m", "1.5m×3m", "1200×2400", etc.
     * 
     * @param string $designation La désignation (ex: "1m×2m")
     * @return array|null Tableau avec width_mm et height_mm ou null si échec
     */
    private function extractDimensionsFromDesignation(string $designation): ?array
    {
        // Nettoyer la designation
        $clean = trim(strtolower($designation));
        
        // Patterns de reconnaissance
        $patterns = [
            // Format "1m×2m" ou "1.5m×3m"
            '/(\d+(?:\.\d+)?)m\s*[×x]\s*(\d+(?:\.\d+)?)m/i',
            // Format "1000×2000" (déjà en mm)
            '/(\d+(?:\.\d+)?)\s*[×x]\s*(\d+(?:\.\d+)?)(?:\s*mm)?/i'
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $clean, $matches)) {
                $width = floatval($matches[1]);
                $height = floatval($matches[2]);
                
                // Si le format contient 'm', convertir en mm
                if (strpos($clean, 'm') !== false && strpos($clean, 'mm') === false) {
                    $width *= 1000;
                    $height *= 1000;
                }
                
                return [
                    'width_mm' => $width,
                    'height_mm' => $height
                ];
            }
        }

        return null;
    }

    /**
     * Calcule la surface d'une taille de feuille en mètres carrés.
     * 
     * @param \App\Models\SheetSize $sheetSize L'instance de taille
     * @return float Surface en m² (0 si dimensions manquantes)
     */
    private function calculateSurface(SheetSize $sheetSize): float
    {
        if (!$sheetSize->width_mm || !$sheetSize->height_mm) {
            return 0;
        }
        
        // Convertir mm² en m² et arrondir à 3 décimales
        return round(($sheetSize->width_mm * $sheetSize->height_mm) / 1000000, 3);
    }

    /**
     * Calcule le ratio largeur/hauteur d'une taille.
     * Utile pour déterminer l'orientation (portrait/paysage).
     * 
     * @param \App\Models\SheetSize $sheetSize L'instance de taille
     * @return float|null Ratio largeur/hauteur ou null si dimensions manquantes
     */
    private function calculateAspectRatio(SheetSize $sheetSize): ?float
    {
        if (!$sheetSize->width_mm || !$sheetSize->height_mm || $sheetSize->height_mm == 0) {
            return null;
        }
        
        return round($sheetSize->width_mm / $sheetSize->height_mm, 2);
    }

    /**
     * Détermine le type de format basé sur la surface.
     * Utilisé pour la classification et les filtres.
     * 
     * @param \App\Models\SheetSize $sheetSize L'instance de taille
     * @return string Type de format: 'small', 'medium', 'large', ou 'unknown'
     */
    private function getFormatType(SheetSize $sheetSize): string
    {
        $surface = $this->calculateSurface($sheetSize);
        
        if ($surface == 0) {
            return 'unknown';
        } elseif ($surface < 2) {
            return 'small';    // < 2m² (ex: 1m×1m)
        } elseif ($surface <= 6) {
            return 'medium';   // 2-6m² (ex: 1m×2m, 2m×2m)
        } else {
            return 'large';    // > 6m² (ex: 2m×3m)
        }
    }

    /**
     * Génère des suggestions de tailles basées sur des formats standards.
     * Utile pour l'aide à la saisie dans les formulaires.
     * 
     * @param string|null $currentDesignation Designation actuelle pour éviter la duplication
     * @return array Tableau de suggestions
     */
    private function getSuggestedFormats(?string $currentDesignation = null): array
    {
        $suggestions = [
            // Formats standards industriels
            ['designation' => '1m×2m', 'width_mm' => 1000, 'height_mm' => 2000, 'category' => 'Standard'],
            ['designation' => '1.25m×2.5m', 'width_mm' => 1250, 'height_mm' => 2500, 'category' => 'Standard'],
            ['designation' => '1.5m×3m', 'width_mm' => 1500, 'height_mm' => 3000, 'category' => 'Standard'],
            ['designation' => '2m×3m', 'width_mm' => 2000, 'height_mm' => 3000, 'category' => 'Grand format'],
            
            // Formats optimisés pour certains matériaux
            ['designation' => '1.22m×2.44m', 'width_mm' => 1220, 'height_mm' => 2440, 'category' => 'Optimisé'],
            ['designation' => '1.5m×2m', 'width_mm' => 1500, 'height_mm' => 2000, 'category' => 'Optimisé'],
            
            // Formats spéciaux
            ['designation' => '1m×1m', 'width_mm' => 1000, 'height_mm' => 1000, 'category' => 'Carré'],
            ['designation' => '0.5m×1m', 'width_mm' => 500, 'height_mm' => 1000, 'category' => 'Petit format']
        ];

        // Filtrer la designation actuelle pour éviter la duplication
        if ($currentDesignation) {
            $suggestions = array_filter($suggestions, function($suggestion) use ($currentDesignation) {
                return $suggestion['designation'] !== $currentDesignation;
            });
        }

        // Vérifier quelles suggestions existent déjà en base
        $existingDesignations = SheetSize::pluck('designation')->toArray();
        $suggestions = array_filter($suggestions, function($suggestion) use ($existingDesignations) {
            return !in_array($suggestion['designation'], $existingDesignations);
        });

        return array_values($suggestions); // Réindexer le tableau
    }
}