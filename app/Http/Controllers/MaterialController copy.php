<?php

namespace App\Http\Controllers;

use PDF;
use App\Models\Material;
use Illuminate\View\View;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Traits\SmartPagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class MaterialController extends Controller
{
    //Utilisation du trait SmartPagination
    use SmartPagination;
    /**
     * Affiche la liste paginée des matériaux, avec des options de recherche et de filtrage.
     * Inclut le nombre de prix de feuilles, de forfaits de découpe et de lignes de devis associées.
     *
     * @param \Illuminate\Http\Request $request La requête HTTP contenant les paramètres de recherche et de filtre.
     * @return \Illuminate\View\View La vue 'materials.index' avec la liste des matériaux.
     */
    public function index(Request $request): View
    {
        // dd('material view');
        // Initialise la requête Eloquent pour le modèle Material.
        // Charge le compte des relations 'sheetPrices', 'cuttingFees' et 'quoteLines' pour chaque matériau.
        // Applique le scope 'ordered' pour trier les matériaux.
        $query = Material::query()
            ->withCount(['sheetPrices', 'cuttingFees', 'quoteLines'])
            ->ordered();

        // Applique les filtres de recherche si le paramètre 'search' est présent dans la requête.
        if ($request->filled('search')) {
            $query->search($request->search);
        }

        // Applique les filtres d'état 'actif' si le paramètre 'active' est présent.
        // 'true' pour les matériaux actifs, 'false' pour les matériaux inactifs.
        if ($request->filled('active')) {
            if ($request->active === 'true') {
                $query->active(); // Utilise le scope 'active' du modèle Material
            } elseif ($request->active === 'false') {
                $query->where('active', false);
            }
        }

        // Récupère les matériaux paginés (15 par page) et conserve les paramètres de la requête dans l'URL de pagination.
        $materials = $query->paginate(15)->withQueryString();

        // Retourne la vue 'materials.index' en lui passant les matériaux récupérés.
        return view('materials.index', compact('materials'));
    }

    /**
     * 🔥 MÉTHODE REFACTORISÉE: Affichage intelligent des matériaux
     * 
     * Cette méthode utilise maintenant la stratégie SmartPagination qui :
     * - Charge tout côté client si peu de matériaux (≤ 500) pour une UX fluide
     * - Utilise la pagination serveur si beaucoup de matériaux (> 500) pour les performances
     * - Décide automatiquement selon le contexte et le volume de données
     * 
     * @param Request $request La requête HTTP contenant les paramètres de recherche et de filtre
     * @return View La vue 'materials.index' avec les données adaptées selon la stratégie
     */
    // public function index(Request $request): View
    // {
    //     // ÉTAPE 1: Construire la requête de base avec toutes les relations nécessaires
    //     // On charge le nombre de relations liées pour afficher dans le tableau
    //     $query = Material::query()
    //         ->withCount([
    //             'sheetPrices',    // Nombre de prix de feuilles associés
    //             'cuttingFees',    // Nombre de forfaits de découpe associés
    //             'quoteLines'      // Nombre de lignes de devis utilisant ce matériau
    //         ]);

    //     // ÉTAPE 2: Appliquer le tri par défaut
    //     // Le scope 'ordered' doit être défini dans le modèle Material
    //     // Généralement : ORDER BY sort_order ASC, name ASC
    //     $query->ordered();

    //     // ÉTAPE 3: 🔥 DÉCISION INTELLIGENTE via le trait SmartPagination
    //     // Le trait va :
    //     // - Compter le nombre total de matériaux
    //     // - Décider entre mode 'client' ou 'server' selon le volume
    //     // - Appliquer les filtres appropriés selon le mode choisi
    //     // - Retourner les données formatées pour la vue
    //     $paginationResult = $this->getSmartPagination(
    //         $query,           // La requête Eloquent
    //         $request,         // Pour récupérer les paramètres de filtre/pagination
    //         500,              // Seuil: si ≤ 500 matériaux → mode client, sinon serveur
    //         15                // Nombre d'éléments par page en mode serveur
    //     );

    //     // ÉTAPE 4: Extraire les données du résultat
    //     // Le trait retourne un tableau avec 'loadStrategy', 'materials', 'meta', 'debug'
    //     $loadStrategy = $paginationResult['loadStrategy']; // 'client' ou 'server'
    //     $materials = $paginationResult['materials'];       // Collection ou LengthAwarePaginator
    //     $meta = $paginationResult['meta'];                 // Métadonnées utiles
    //     $debug = $paginationResult['debug'];               // Infos de debug

    //     // ÉTAPE 5: Log pour traçabilité (optionnel, à retirer en production)
    //     Log::info('MaterialController@index - Stratégie utilisée', [
    //         'strategy' => $loadStrategy,
    //         'total_materials' => $meta['total_count'],
    //         'reason' => $debug['strategy_reason'],
    //         'has_filters' => $request->hasAny(['search', 'active']),
    //         'user_id' => auth()->id()
    //     ]);

    //     // ÉTAPE 6: Retourner la vue avec toutes les données nécessaires
    //     return view('materials.index', [
    //         // 🔥 NOUVEAU: Stratégie de chargement pour le JavaScript
    //         'loadStrategy' => $loadStrategy,
            
    //         // Données des matériaux (format selon stratégie)
    //         'materials' => $materials,
            
    //         // 🔥 NOUVEAU: Métadonnées pour la vue et JavaScript
    //         'meta' => $meta,
            
    //         // 🔥 NOUVEAU: Informations de debug (optionnelles)
    //         'debug' => $debug,
            
    //         // 🔥 NOUVEAU: Flag pour le JavaScript Alpine.js
    //         'isClientSide' => $loadStrategy === 'client',
            
    //         // Données supplémentaires pour la vue (si nécessaires)
    //         'filters' => [
    //             'search' => $request->get('search', ''),
    //             'active' => $request->get('active', ''),
    //             'sort_by' => $request->get('sort_by', 'name'),
    //             'sort_direction' => $request->get('sort_direction', 'asc')
    //         ]
    //     ]);
    // }






















    /**
     * Affiche le formulaire de création d'un nouveau matériau.
     *
     * @return \Illuminate\View\View La vue 'materials.create' pour la création.
     */
    public function create(): View
    {
        // Retourne la vue 'materials.create' qui contient le formulaire d'ajout d'un nouveau matériau.
        return view('materials.create');
    }

    /**
     * Stocke un nouveau matériau créé dans la base de données.
     * Valide les données de la requête avant la création.
     *
     * @param \Illuminate\Http\Request $request La requête HTTP contenant les données du nouveau matériau.
     * @return \Illuminate\Http\RedirectResponse Une redirection vers la page de détails du matériau ou en arrière avec des erreurs.
     */
    // public function store(Request $request): RedirectResponse|JsonResponse
    // {
    //     try {
    //         // Valide les données entrantes de la requête.
    //         // 'name' et 'slug' doivent être uniques dans la table 'materials'.
    //         // 'color_code' doit être un code hexadécimal valide.
    //         $validated = $request->validate([
    //             'name' => 'required|string|max:100|unique:materials,name',
    //             'slug' => 'nullable|string|max:100|unique:materials,slug',
    //             'description' => 'nullable|string',
    //             'color_code' => 'nullable|string|size:7|regex:/^#[0-9A-Fa-f]{6}$/',
    //             'active' => 'boolean',
    //             'sort_order' => 'integer|min:0'
    //         ]);

    //     } catch (ValidationException $e) {
    //         // Gestion des erreurs de validation pour les requêtes AJAX
    //         if ($request->expectsJson()) {
    //             return response()->json([
    //                 'success' => false,
    //                 'message' => 'Erreurs de validation détectées',
    //                 'errors' => $e->errors()
    //             ], 422);
    //         }
            
    //         // Pour les requêtes HTML classiques, on laisse Laravel gérer
    //         throw $e;
    //     }

    //     try {
    //         // Génération automatique du slug si vide
    //         if (empty($validated['slug'])) {
    //             $validated['slug'] = Str::slug($validated['name']);
                
    //             // Vérifie l'unicité du slug généré
    //             $originalSlug = $validated['slug'];
    //             $counter = 1;
    //             while (Material::where('slug', $validated['slug'])->exists()) {
    //                 $validated['slug'] = $originalSlug . '-' . $counter;
    //                 $counter++;
    //             }
    //         }

    //         // Valeurs par défaut
    //         $validated['active'] = $validated['active'] ?? true;
    //         $validated['sort_order'] = $validated['sort_order'] ?? 0;
    //         $validated['color_code'] = $validated['color_code'] ?? '#4A5568';

    //         // Crée un nouveau matériau dans la base de données avec les données validées
    //         $material = Material::create($validated);

    //         // ✅ Réponse pour les requêtes AJAX (JSON)
    //         // if ($request->expectsJson()) {
    //         //     return response()->json([
    //         //         'success' => true,
    //         //         'message' => "Matériau '{$material->name}' créé avec succès.",
    //         //         'redirect' => route('materials.show', $material),
    //         //         'material' => [
    //         //             'id' => $material->id,
    //         //             'name' => $material->name,
    //         //             'slug' => $material->slug,
    //         //             'color_code' => $material->color_code,
    //         //             'active' => $material->active,
    //         //             'sort_order' => $material->sort_order
    //         //         ]
    //         //     ], 201);
    //         // }

    //         // // ✅ Redirection pour les formulaires HTML classiques
    //         // return redirect()
    //         //     ->route('materials.show', $material)
    //         //     ->with('success', "Matériau '{$material->name}' créé avec succès.");
    //         if ($request->expectsJson()) {
    //             return response()->json([
    //                 'success' => true,
    //                 'message' => "Matériau '{$material->name}' créé avec succès.",
    //                 'redirect' => route('materials.show', $material),
    //                 'material' => [
    //                     'id' => $material->id,
    //                     'name' => $material->name,
    //                     'slug' => $material->slug,
    //                     'color_code' => $material->color_code,
    //                     'active' => $material->active,
    //                     'sort_order' => $material->sort_order,
    //                     // Ajouter ces données pour l'affichage
    //                     'description' => $material->description,
    //                     'sheet_prices_count' => 0, // Nouveau matériau
    //                     'cutting_fees_count' => 0, // Nouveau matériau
    //                     'quote_lines_count' => 0,  // Nouveau matériau
    //                 ]
    //             ], 201);
    //         }

    //     } catch (\Exception $e) {
    //         // Log de l'erreur pour débogage
    //         Log::error('Erreur lors de la création du matériau', [
    //             'error' => $e->getMessage(),
    //             'trace' => $e->getTraceAsString(),
    //             'data' => $validated ?? $request->all()
    //         ]);

    //         // ✅ Réponse d'erreur pour les requêtes AJAX
    //         if ($request->expectsJson()) {
    //             return response()->json([
    //                 'success' => false,
    //                 'message' => 'Erreur lors de la création du matériau: ' . $e->getMessage(),
    //                 'errors' => []
    //             ], 500);
    //         }

    //         // ✅ Redirection d'erreur pour les formulaires HTML
    //         return back()
    //             ->withInput()
    //             ->with('error', 'Erreur lors de la création du matériau: ' . $e->getMessage());
    //     }
    // }


    /**
     * 🔥 MÉTHODE AMÉLIORÉE: Stockage d'un nouveau matériau avec gestion smart
     * 
     * Cette méthode est optimisée pour fonctionner avec les deux modes de pagination :
     * - Mode client : retourne toutes les données du matériau pour l'ajout côté JavaScript
     * - Mode serveur : retourne les données minimales pour l'insertion DOM
     * 
     * Le front-end déterminera automatiquement comment intégrer le nouveau matériau.
     * 
     * @param Request $request La requête HTTP contenant les données du nouveau matériau
     * @return RedirectResponse|JsonResponse Redirection ou réponse JSON selon le type de requête
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        try {
            // ÉTAPE 1: Validation des données entrantes
            // Règles strictes pour garantir la qualité des données
            $validated = $request->validate([
                'name' => 'required|string|max:100|unique:materials,name',
                'slug' => 'nullable|string|max:100|unique:materials,slug',
                'description' => 'nullable|string',
                'color_code' => 'nullable|string|size:7|regex:/^#[0-9A-Fa-f]{6}$/',
                'active' => 'boolean',
                'sort_order' => 'integer|min:0'
            ]);

        } catch (ValidationException $e) {
            // 🔥 GESTION AMÉLIORÉE: Différencier les réponses selon le type de requête
            if ($request->expectsJson()) {
                // Réponse JSON structurée pour les requêtes AJAX
                return response()->json([
                    'success' => false,
                    'message' => 'Erreurs de validation détectées',
                    'errors' => $e->errors(),
                    'error_type' => 'validation'
                ], 422);
            }
            
            // Pour les requêtes HTML classiques, Laravel gère automatiquement
            throw $e;
        }

        try {
            // ÉTAPE 2: Préparation et normalisation des données
            
            // 🔥 AMÉLIORATION: Génération intelligente du slug
            if (empty($validated['slug'])) {
                $validated['slug'] = $this->generateUniqueSlug($validated['name']);
            } else {
                // Vérifier l'unicité même si fourni manuellement
                $validated['slug'] = $this->ensureUniqueSlug($validated['slug']);
            }

            // Valeurs par défaut intelligentes
            $validated['active'] = $validated['active'] ?? true;
            $validated['sort_order'] = $validated['sort_order'] ?? $this->getNextSortOrder();
            $validated['color_code'] = $validated['color_code'] ?? $this->getRandomMaterialColor();

            // ÉTAPE 3: Création du matériau en base de données
            $material = Material::create($validated);

            // ÉTAPE 4: Charger les relations pour la réponse complète
            // Nécessaire pour avoir les mêmes données que dans l'index
            $material->loadCount(['sheetPrices', 'cuttingFees', 'quoteLines']);

            // ÉTAPE 5: Log de l'action pour audit
            Log::info('Nouveau matériau créé', [
                'material_id' => $material->id,
                'material_name' => $material->name,
                'user_id' => auth()->id(),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent()
            ]);

            // ÉTAPE 6: 🔥 RÉPONSE OPTIMISÉE pour les requêtes AJAX
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Matériau '{$material->name}' créé avec succès.",
                    
                    // 🔥 NOUVEAU: Données complètes pour l'intégration smart côté client
                    'material' => [
                        // Données de base
                        'id' => $material->id,
                        'name' => $material->name,
                        'slug' => $material->slug,
                        'description' => $material->description,
                        'color_code' => $material->color_code,
                        'active' => $material->active,
                        'sort_order' => $material->sort_order,
                        
                        // 🔥 NOUVEAU: Compteurs pour l'affichage tableau
                        'sheet_prices_count' => $material->sheet_prices_count ?? 0,
                        'cutting_fees_count' => $material->cutting_fees_count ?? 0,
                        'quote_lines_count' => $material->quote_lines_count ?? 0,
                        
                        // 🔥 NOUVEAU: Métadonnées pour l'affichage
                        'created_at' => $material->created_at->toISOString(),
                        'updated_at' => $material->updated_at->toISOString(),
                        'created_at_human' => $material->created_at->diffForHumans(),
                        
                        // 🔥 NOUVEAU: Liens pour les actions (utile pour mode serveur)
                        'urls' => [
                            'show' => route('materials.show', $material),
                            'edit' => route('materials.edit', $material),
                            'delete' => route('materials.destroy', $material)
                        ]
                    ],
                    
                    // 🔥 NOUVEAU: Métadonnées pour le front-end
                    'meta' => [
                        'total_materials_now' => Material::count(), // Nouveau total après ajout
                        'should_refresh_stats' => true,            // Indique s'il faut mettre à jour les stats
                        'redirect_url' => route('materials.show', $material)
                    ]
                ], 201);
            }

            // ÉTAPE 7: Redirection classique pour les formulaires HTML
            return redirect()
                ->route('materials.show', $material)
                ->with('success', "Matériau '{$material->name}' créé avec succès.");

        } catch (\Exception $e) {
            // ÉTAPE 8: Gestion d'erreur unifiée et logging
            
            // Log détaillé pour le debugging
            Log::error('Erreur lors de la création du matériau', [
                'error_message' => $e->getMessage(),
                'error_trace' => $e->getTraceAsString(),
                'input_data' => $validated ?? $request->all(),
                'user_id' => auth()->id(),
                'ip' => $request->ip()
            ]);

            // 🔥 RÉPONSE D'ERREUR pour les requêtes AJAX
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la création du matériau: ' . $e->getMessage(),
                    'error_type' => 'server_error',
                    'errors' => []
                ], 500);
            }

            // Redirection d'erreur pour les formulaires HTML
            return back()
                ->withInput()
                ->with('error', 'Erreur lors de la création du matériau: ' . $e->getMessage());
        }
    }

     // === MÉTHODES UTILITAIRES PRIVÉES ===

    /**
     * 🔥 NOUVELLE MÉTHODE: Génère un slug unique basé sur le nom
     */
    private function generateUniqueSlug(string $name): string
    {
        $baseSlug = Str::slug($name);
        return $this->ensureUniqueSlug($baseSlug);
    }

    /**
     * 🔥 NOUVELLE MÉTHODE: S'assure qu'un slug est unique en ajoutant un suffixe si nécessaire
     */
    private function ensureUniqueSlug(string $slug): string
    {
        $originalSlug = $slug;
        $counter = 1;
        
        // Boucle jusqu'à trouver un slug unique
        while (Material::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }
        
        return $slug;
    }

    /**
     * 🔥 NOUVELLE MÉTHODE: Calcule le prochain ordre de tri automatiquement
     */
    private function getNextSortOrder(): int
    {
        $maxOrder = Material::max('sort_order') ?? 0;
        return $maxOrder + 10; // Incréments de 10 pour permettre l'insertion entre
    }

    /**
     * 🔥 NOUVELLE MÉTHODE: Retourne une couleur aléatoire pour les matériaux
     */
    private function getRandomMaterialColor(): string
    {
        $materialColors = [
            '#4A5568', // Gris (défaut)
            '#2D3748', // Gris foncé (acier)
            '#C53030', // Rouge (cuivre)
            '#D69E2E', // Jaune (laiton)
            '#38A169', // Vert (aluminium anodisé)
            '#3182CE', // Bleu (inox)
            '#805AD5', // Violet (titane)
            '#E53E3E'  // Rouge vif (acier spécialisé)
        ];
        
        return $materialColors[array_rand($materialColors)];
    }



















    /**
     * Affiche les détails du matériau spécifié.
     * Charge les prix des feuilles et les forfaits de découpe actifs et ordonnés.
     * Calcule des statistiques d'utilisation du matériau.
     *
     * @param \App\Models\Material $material L'instance du modèle Material à afficher.
     * @return \Illuminate\View\View La vue 'materials.show' avec les détails du matériau et les statistiques.
     */
    public function show(Material $material): View
    {
        // Charge les relations 'sheetPrices' et 'cuttingFees' du matériau.
        // Les relations sont filtrées pour n'inclure que les éléments actifs et sont ordonnées par épaisseur.
        $material->load([
            'sheetPrices' => function ($query) {
                $query->active()->orderBy('thickness_mm');
            },
            'cuttingFees' => function ($query) {
                $query->active()->orderBy('thickness_from');
            }
        ]);

        // Calcule diverses statistiques d'utilisation pour le matériau.
        $stats = [
            'total_quotes' => $material->quoteLines()->count(), // Nombre total de lignes de devis utilisant ce matériau
            'recent_quotes' => $material->quoteLines()
                ->whereHas('quote', function ($q) {
                    $q->where('created_at', '>=', now()->subDays(30)); // Devis récents (moins de 30 jours)
                })->count(),
            'total_revenue' => $material->quoteLines()
                ->whereHas('quote', function ($q) {
                    $q->where('status', 'accepte'); // Revenu total des devis acceptés
                })->sum('line_total'),
            'available_thicknesses' => $material->getAvailableThicknesses(), // Épaisseurs disponibles pour ce matériau
            'has_complete_pricing' => $material->hasPricing() // Indique si le matériau a une tarification complète
        ];

        // Retourne la vue 'materials.show' en lui passant le matériau et ses statistiques.
        return view('materials.show', compact('material', 'stats'));
    }

    /**
     * Affiche le formulaire d'édition du matériau spécifié.
     *
     * @param \App\Models\Material $material L'instance du modèle Material à éditer.
     * @return \Illuminate\View\View La vue 'materials.edit' pour l'édition.
     */
    public function edit(Material $material): View
    {
        // Retourne la vue 'materials.edit' en lui passant le matériau à modifier.
        return view('materials.edit', compact('material'));
    }


    /**
     * Met à jour un matériau existant dans la base de données.
     * 
     * Cette méthode gère à la fois les requêtes AJAX (JSON) et les soumissions 
     * de formulaire classiques (HTML redirect).
     * 
     * @param Request $request
     * @param Material $material
     * @return RedirectResponse|JsonResponse
     */
    public function update(Request $request, Material $material): RedirectResponse|JsonResponse
    {
        try {
            // Valide les données entrantes de la requête.
            // 'name' et 'slug' doivent rester uniques, en ignorant l'ID du matériau actuel.
            $validated = $request->validate([
                'name' => 'required|string|max:100|unique:materials,name,' . $material->id,
                'slug' => 'nullable|string|max:100|unique:materials,slug,' . $material->id,
                'description' => 'nullable|string',
                'color_code' => 'nullable|string|size:7|regex:/^#[0-9A-Fa-f]{6}$/',
                'active' => 'boolean',
                'sort_order' => 'integer|min:0'
            ]);

        } catch (ValidationException $e) {
            // Gestion des erreurs de validation pour les requêtes AJAX
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreurs de validation détectées',
                    'errors' => $e->errors()
                ], 422);
            }
            
            // Pour les requêtes HTML classiques, on laisse Laravel gérer
            throw $e;
        }

        try {
            // Sauvegarde des données originales pour comparaison
            $originalData = $material->only(['name', 'slug', 'description', 'color_code', 'active', 'sort_order']);

            // Génération automatique du slug si vide
            if (empty($validated['slug'])) {
                $validated['slug'] = Str::slug($validated['name']);
                
                // Vérifie l'unicité du slug généré (en excluant le matériau actuel)
                $originalSlug = $validated['slug'];
                $counter = 1;
                while (Material::where('slug', $validated['slug'])->where('id', '!=', $material->id)->exists()) {
                    $validated['slug'] = $originalSlug . '-' . $counter;
                    $counter++;
                }
            }

            // Valeurs par défaut pour les champs optionnels
            $validated['active'] = $validated['active'] ?? false;
            $validated['sort_order'] = $validated['sort_order'] ?? 0;
            $validated['color_code'] = $validated['color_code'] ?? '#4A5568';
            $validated['description'] = $validated['description'] ?? '';

            // Détection des changements réels
            $hasChanges = false;
            $changes = [];
            foreach ($validated as $key => $value) {
                if ($originalData[$key] != $value) {
                    $hasChanges = true;
                    $changes[$key] = [
                        'old' => $originalData[$key],
                        'new' => $value
                    ];
                }
            }

            // Si aucun changement détecté
            if (!$hasChanges) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => true,
                        'message' => 'Aucune modification détectée.',
                        'redirect' => route('materials.show', $material),
                        'no_changes' => true
                    ]);
                }

                return redirect()
                    ->route('materials.show', $material)
                    ->with('info', 'Aucune modification n\'a été apportée au matériau.');
            }

            // Met à jour le matériau dans la base de données avec les données validées
            $material->update($validated);

            // Log des modifications pour audit
            Log::info('Matériau mis à jour', [
                'material_id' => $material->id,
                'material_name' => $material->name,
                'user_id' => auth()->id(),
                'changes' => $changes
            ]);

            // ✅ Réponse pour les requêtes AJAX (JSON)
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Matériau '{$material->name}' mis à jour avec succès.",
                    'redirect' => route('materials.show', $material),
                    'material' => [
                        'id' => $material->id,
                        'name' => $material->name,
                        'slug' => $material->slug,
                        'color_code' => $material->color_code,
                        'active' => $material->active,
                        'sort_order' => $material->sort_order
                    ],
                    'changes' => $changes
                ]);
            }

            // ✅ Redirection pour les formulaires HTML classiques
            return redirect()
                ->route('materials.show', $material)
                ->with('success', "Matériau '{$material->name}' mis à jour avec succès.");

        } catch (\Exception $e) {
            // Log de l'erreur pour débogage
            Log::error('Erreur lors de la mise à jour du matériau', [
                'material_id' => $material->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'data' => $validated ?? $request->all()
            ]);

            // ✅ Réponse d'erreur pour les requêtes AJAX
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la mise à jour du matériau: ' . $e->getMessage(),
                    'errors' => []
                ], 500);
            }

            // ✅ Redirection d'erreur pour les formulaires HTML
            return back()
                ->withInput()
                ->with('error', 'Erreur lors de la mise à jour: ' . $e->getMessage());
        }
    }

    /**
     * Supprime le matériau spécifié de la base de données.
     * Vérifie si le matériau est utilisé dans des devis avant de le supprimer.
     *
     * @param \App\Models\Material $material L'instance du modèle Material à supprimer.
     * @return \Illuminate\Http\RedirectResponse Une redirection vers la liste des matériaux ou en arrière avec des erreurs.
     */
    public function destroy(Request $request, Material $material): RedirectResponse|JsonResponse
    {
        try {
            // Vérifier l'utilisation
            $quoteUsage = $material->quoteLines()->count();
            $sheetPricesUsage = $material->sheetPrices()->count();
            $cuttingFeesUsage = $material->cuttingFees()->count();
            
            if ($quoteUsage > 0 || $sheetPricesUsage > 0 || $cuttingFeesUsage > 0) {
                $message = "Impossible de supprimer ce matériau car il est utilisé dans {$quoteUsage} devis, {$sheetPricesUsage} prix feuilles et {$cuttingFeesUsage} forfaits découpe.";
                
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $message,
                        'usage_count' => $quoteUsage + $sheetPricesUsage + $cuttingFeesUsage
                    ], 422);
                }
                
                return back()->with('error', $message);
            }

            $materialName = $material->name;
            $material->delete();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Matériau '{$materialName}' supprimé avec succès."
                ]);
            }

            return redirect()->route('materials.index')
                ->with('success', "Matériau '{$materialName}' supprimé avec succès.");

        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la suppression: ' . $e->getMessage()
                ], 500);
            }

            return back()->with('error', 'Erreur lors de la suppression: ' . $e->getMessage());
        }
    }

    /**
     * Inverse le statut actif (active/inactive) d'un matériau.
     * Retourne une réponse JSON indiquant le succès et le nouveau statut.
     *
     * @param \App\Models\Material $material L'instance du modèle Material dont le statut doit être modifié.
     * @return \Illuminate\Http\JsonResponse Une réponse JSON indiquant le succès, le nouveau statut et un message.
     */
    public function toggleStatus(Material $material): JsonResponse
    {
        try {
            // Inverse la valeur du champ 'active' du matériau.
            $material->update(['active' => !$material->active]);

            // Retourne une réponse JSON avec le succès, le nouveau statut et un message approprié.
            return response()->json([
                'success' => true,
                'active' => $material->active,
                'message' => $material->active
                    ? "Matériau '{$material->name}' activé."
                    : "Matériau '{$material->name}' désactivé."
            ]);

        } catch (\Exception $e) {
            // En cas d'erreur, retourne une réponse JSON avec un message d'erreur et un code HTTP 500.
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du changement de statut: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Récupère les informations de tarification d'un matériau (prix des feuilles, forfaits de découpe, épaisseurs disponibles).
     * Peut filtrer par épaisseur si spécifiée.
     * Utilisé pour les appels API/AJAX.
     *
     * @param \App\Models\Material $material L'instance du modèle Material.
     * @param \Illuminate\Http\Request $request La requête HTTP, peut contenir le paramètre 'thickness'.
     * @return \Illuminate\Http\JsonResponse Une réponse JSON avec les données de tarification.
     */
    public function getPricing(Material $material, Request $request): JsonResponse
    {
        // Récupère le paramètre 'thickness' de la requête.
        $thickness = $request->input('thickness');

        // Si aucune épaisseur n'est spécifiée, retourne tous les prix de feuilles et forfaits de découpe actifs, ainsi que toutes les épaisseurs disponibles.
        if (!$thickness) {
            return response()->json([
                'sheet_prices' => $material->activeSheetPrices, // Relation activeSheetPrices du modèle Material
                'cutting_fees' => $material->activeCuttingFees, // Relation activeCuttingFees du modèle Material
                'thicknesses' => $material->getAvailableThicknesses() // Méthode du modèle pour obtenir les épaisseurs
            ]);
        }

        // Si une épaisseur est spécifiée, récupère le prix de la feuille et le forfait de découpe correspondants.
        $sheetPrice = $material->getSheetPrice($thickness); // Méthode du modèle pour obtenir le prix de la feuille
        $cuttingFee = $material->getCuttingFee($thickness); // Méthode du modèle pour obtenir le forfait de découpe

        // Retourne une réponse JSON avec le prix de la feuille, le forfait de découpe et un indicateur de tarification complète.
        return response()->json([
            'sheet_price' => $sheetPrice,
            'cutting_fee' => $cuttingFee,
            'has_pricing' => $sheetPrice && $cuttingFee // Vrai si les deux prix sont trouvés
        ]);
    }

    /**
     * Calcule le coût d'un matériau en fonction de l'épaisseur, de la quantité et de l'inclusion des feuilles.
     * Utilisé pour les appels API/AJAX.
     *
     * @param \App\Models\Material $material L'instance du modèle Material.
     * @param \Illuminate\Http\Request $request La requête HTTP contenant 'thickness', 'quantity' et 'include_sheets'.
     * @return \Illuminate\Http\JsonResponse Une réponse JSON avec le coût calculé.
     */
    public function calculateCost(Material $material, Request $request): JsonResponse
    {
        // Valide les paramètres nécessaires pour le calcul du coût.
        $validated = $request->validate([
            'thickness' => 'required|numeric|min:0.1',
            'quantity' => 'required|integer|min:1',
            'include_sheets' => 'boolean' // Optionnel, par défaut à true dans la méthode calculateCost
        ]);

        // Appelle la méthode 'calculateCost' du modèle Material pour obtenir le coût.
        $cost = $material->calculateCost(
            $validated['thickness'],
            $validated['quantity'],
            $validated['include_sheets'] ?? true // Utilise true par défaut si non fourni
        );

        // Retourne le coût calculé en format JSON.
        return response()->json($cost);
    }


    /**
     * Export des données du matériau
     */
    public function export(Material $material)
    {
        $filename = 'materiau-' . $material->slug . '-' . now()->format('Y-m-d') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$filename\"",
        ];
        
        $callback = function() use ($material) {
            $file = fopen('php://output', 'w');
            
            // Headers CSV
            fputcsv($file, ['Type', 'Épaisseur (mm)', 'Prix (FCFA)', 'Statut']);
            
            // Prix feuilles
            foreach ($material->sheetPrices as $price) {
                fputcsv($file, [
                    'Prix feuille',
                    $price->thickness_mm,
                    $price->unit_price,
                    $price->active ? 'Actif' : 'Inactif'
                ]);
            }
            
            // Forfaits découpe
            foreach ($material->cuttingFees as $fee) {
                fputcsv($file, [
                    'Forfait découpe',
                    $fee->thickness_from . '-' . $fee->thickness_to,
                    $fee->fee_amount,
                    $fee->active ? 'Actif' : 'Inactif'
                ]);
            }
            
            fclose($file);
        };
        
        return response()->stream($callback, 200, $headers);
    }

  

    /**
     * Effectue des opérations groupées (activation, désactivation, suppression) sur plusieurs matériaux.
     * Valide l'action et la liste des matériaux.
     *
     * @param \Illuminate\Http\Request $request La requête HTTP contenant l'action et les IDs des matériaux.
     * @return \Illuminate\Http\RedirectResponse Une redirection en arrière avec un message de succès ou d'erreur.
     */
    public function bulkAction(Request $request): RedirectResponse
    {
        // Valide l'action demandée et la liste des matériaux.
        // 'action' doit être 'activate', 'deactivate' ou 'delete'.
        // 'materials' doit être un tableau d'IDs de matériaux existants et non vide.
        $validated = $request->validate([
            'action' => 'required|in:activate,deactivate,delete',
            'materials' => 'required|array|min:1',
            'materials.*' => 'exists:materials,id'
        ]);

        try {
            // Récupère les matériaux concernés par l'action.
            $materials = Material::whereIn('id', $validated['materials']);
            $count = $materials->count(); // Compte le nombre de matériaux affectés.

            // Exécute l'action en fonction de la valeur validée.
            switch ($validated['action']) {
                case 'activate':
                    $materials->update(['active' => true]); // Active les matériaux.
                    $message = "{$count} matériau(x) activé(s).";
                    break;

                case 'deactivate':
                    $materials->update(['active' => false]); // Désactive les matériaux.
                    $message = "{$count} matériau(x) désactivé(s).";
                    break;

                case 'delete':
                    // Avant de supprimer, vérifie si l'un des matériaux est utilisé dans des lignes de devis.
                    // Note : la requête 'whereHas' est appliquée à la collection filtrée par 'whereIn',
                    // ce qui garantit qu'on ne vérifie que les matériaux sélectionnés pour la suppression.
                    $hasUsage = Material::whereIn('id', $validated['materials'])->whereHas('quoteLines')->exists();
                    if ($hasUsage) {
                        // Si des dépendances existent, redirige en arrière avec un message d'erreur.
                        return back()->with('error',
                            'Certains matériaux ne peuvent pas être supprimés car ils sont utilisés dans des devis.');
                    }
                    // Si aucune dépendance, procède à la suppression.
                    $materials->delete();
                    $message = "{$count} matériau(x) supprimé(s).";
                    break;
            }

            // Redirige en arrière avec un message de succès.
            return back()->with('success', $message);

        } catch (\Exception $e) {
            // En cas d'erreur, redirige en arrière avec un message d'erreur.
            return back()->with('error', 'Erreur lors de l\'opération: ' . $e->getMessage());
        }
    }
}