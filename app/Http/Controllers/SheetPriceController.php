<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Material;
use App\Models\SheetSize;
use Illuminate\View\View;
use App\Models\SheetPrice;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\SheetPriceRequest;

class SheetPriceController extends Controller
{
    /**
     * Affiche une liste paginée des prix des feuilles, avec des options de recherche et de filtrage.
     * Inclut des statistiques globales sur les prix des feuilles.
     * la pagination fonctionne
     * @param \Illuminate\Http\Request $request La requête HTTP contenant les paramètres de recherche et de filtre.
     * @return \Illuminate\View\View La vue 'sheet-prices.index' avec la liste des prix, les matériaux et les statistiques.
     */
    public function index(Request $request): View
    {
        // Initialise la requête Eloquent pour le modèle SheetPrice.
        // Charge la relation 'material' et ordonne par 'material_id' puis 'thickness_mm'.
        // $query = SheetPrice::with('material')
        $query = SheetPrice::with(['material', 'sheetSize'])
            ->orderBy('material_id')
            ->orderBy('created_at')
            ->orderBy('thickness_mm');

        // Applique le filtre par 'material_id' si spécifié dans la requête.
        if ($request->filled('material_id')) {
            $query->where('material_id', $request->material_id);
        }

        // Applique le filtre d'état 'actif' si spécifié.
        // 'true' pour les prix actifs, 'false' pour les prix inactifs.
        if ($request->filled('active')) {
            if ($request->active === 'true') {
                $query->active(); // Utilise le scope 'active' du modèle SheetPrice
            } elseif ($request->active === 'false') {
                $query->where('active', false);
            }
        }

        // Applique le filtre de recherche si le paramètre 'search' est présent.
        // La méthode 'search' est probablement un scope défini dans le modèle SheetPrice.
        if ($request->filled('search')) {
            $query->search($request->search);
        }

        // Applique le filtre par plage d'épaisseur si 'thickness_from' et 'thickness_to' sont spécifiés.
        if ($request->filled('thickness_from') && $request->filled('thickness_to')) {
            $query->whereBetween('thickness_mm', [
                $request->thickness_from, 
                $request->thickness_to
            ]);
        }

        // Applique le filtre par 'size_id' si spécifié dans la requête.
        if ($request->filled('size_id')) {
            $query->where('size_id', $request->size_id);
        }

        // Récupère les prix des feuilles paginés (20 par page) et conserve les paramètres de la requête dans l'URL de pagination.
        $sheetPrices = $query->paginate(20)->withQueryString();
        
        // Récupère tous les matériaux actifs et ordonnés pour les filtres ou les sélections.
        $materials = Material::active()->ordered()->get();
        // Récupère toutes les tailles de feuilles actives pour le modal de création
        $sheetSizes = SheetSize::where('active', true)->orderBy('designation')->get();

        // Calcule des statistiques globales sur les prix des feuilles.
        $stats = [
            'total_prices' => SheetPrice::count(), // Nombre total de prix de feuilles
            'active_prices' => SheetPrice::active()->count(), // Nombre de prix de feuilles actifs
            'materials_count' => SheetPrice::distinct('material_id')->count(), // Nombre de matériaux distincts ayant des prix
            'average_price' => SheetPrice::active()->avg('unit_price'), // Prix unitaire moyen des prix actifs
            'price_range' => [
                'min' => SheetPrice::active()->min('unit_price'), // Prix unitaire minimum des prix actifs
                'max' => SheetPrice::active()->max('unit_price') // Prix unitaire maximum des prix actifs
            ]
        ];

        // Retourne la vue 'sheet-prices.index' en lui passant les prix, les matériaux et les statistiques.
        // return view('sheet-prices.index', compact('sheetPrices', 'materials', 'stats'));
        return view('sheet-prices.index', compact('sheetPrices', 'materials', 'sheetSizes', 'stats'));

    }

    /**
     * Affiche les prix des feuilles pour un matériau spécifique.
     * Permet de filtrer par statut actif.
     *
     * @param \App\Models\Material $material L'instance du modèle Material pour lequel afficher les prix.
     * @param \Illuminate\Http\Request $request La requête HTTP, peut contenir le paramètre 'active'.
     * @return \Illuminate\View\View La vue 'sheet-prices.by-material' avec les prix du matériau et une analyse des variations.
     */
    public function byMaterial(Material $material, Request $request): View
    {
        // Initialise la requête pour les prix des feuilles du matériau spécifié, ordonnés par épaisseur.
        $query = $material->sheetPrices()->orderedByThickness();

        // Applique le filtre d'état 'actif' si spécifié.
        if ($request->filled('active')) {
            if ($request->active === 'true') {
                $query->active(); // Utilise le scope 'active' du modèle SheetPrice
            } elseif ($request->active === 'false') {
                $query->where('active', false);
            }
        }

        // Récupère les prix des feuilles paginés (15 par page) et conserve les paramètres de la requête.
        $sheetPrices = $query->paginate(15)->withQueryString();

        // Effectue une analyse des variations de prix pour le matériau.
        $priceAnalysis = $this->analyzePriceVariations($material);

        // Retourne la vue 'sheet-prices.by-material' en lui passant le matériau, ses prix et l'analyse.
        return view('sheet-prices.by-material', compact('material', 'sheetPrices', 'priceAnalysis'));
    }

    /**
     * Affiche le formulaire de création d'un nouveau prix de feuille.
     * Permet de présélectionner un matériau si 'material_id' est fourni dans la requête.
     *
     * @param \Illuminate\Http\Request $request La requête HTTP, peut contenir le paramètre 'material_id'.
     * @return \Illuminate\View\View La vue 'sheet-prices.create' avec les matériaux disponibles et le matériau sélectionné.
     */
    // public function create(Request $request): View
    // {
    //     // Récupère tous les matériaux actifs et ordonnés pour la sélection dans le formulaire.
    //     $materials = Material::active()->ordered()->get();
    //     $selectedMaterial = null;

    //     // Si un 'material_id' est fourni dans la requête, tente de récupérer le matériau correspondant.
    //     if ($request->filled('material_id')) {
    //         $selectedMaterial = Material::find($request->material_id);
    //     }

    //     // Retourne la vue 'sheet-prices.create' en lui passant les matériaux et le matériau présélectionné.
    //     return view('sheet-prices.create', compact('materials', 'selectedMaterial'));
    // }

    public function create(Request $request): View
    {
        // Récupère tous les matériaux actifs et ordonnés pour la sélection dans le formulaire.
        $materials = Material::active()->ordered()->get();
        
        // Récupère toutes les tailles de feuilles actives pour la sélection
        $sheetSizes = SheetSize::where('active', true)->orderBy('designation')->get();
        
        $selectedMaterial = null;
        $selectedSheetSize = null;

        // Si un 'material_id' est fourni dans la requête, tente de récupérer le matériau correspondant.
        if ($request->filled('material_id')) {
            $selectedMaterial = Material::find($request->material_id);
        }
        
        // Si une 'size_id' est fournie dans la requête, tente de récupérer la taille correspondante.
        if ($request->filled('size_id')) {
            $selectedSheetSize = SheetSize::find($request->size_id);
        }

        // Retourne la vue 'sheet-prices.create' en lui passant toutes les données nécessaires.
        return view('sheet-prices.create', compact('materials', 'sheetSizes', 'selectedMaterial', 'selectedSheetSize'));
    }

    /**
     * Stocke un nouveau prix de feuille dans la base de données.
     * Valide les données de la requête avant la création.
     *
     * @param \Illuminate\Http\Request $request La requête HTTP contenant les données du nouveau prix de feuille.
     * @return \Illuminate\Http\RedirectResponse Une redirection vers la page de détails du prix ou en arrière avec des erreurs.
     */
 

    public function store(SheetPriceRequest $request)
    {
        try {
            // Les données sont déjà validées par SheetPriceRequest
            // Pas besoin de re-valider ici !
            
            $validated = $request->validated();

            // Créer le nouveau prix de feuille avec les données validées
            $sheetPrice = SheetPrice::create($validated);
            
            // Charger la relation matériau pour les réponses
            // $sheetPrice->load('material');
            $sheetPrice->load(['material', 'sheetSize']);

            // === GESTION DES RÉPONSES SELON LE TYPE DE REQUÊTE ===

            if ($request->expectsJson()) {
                // REQUÊTE AJAX - Retourner une réponse JSON structurée
                return response()->json([
                    'success' => true,
                    // 'message' => "Prix feuille {$sheetPrice->material->name} {$sheetPrice->thickness_mm}mm créé avec succès.",
                    'message' => "Prix feuille {$sheetPrice->material->name} {$sheetPrice->thickness_mm}mm {$sheetPrice->sheetSize->designation} créé avec succès.",

                    'price' => [
                        // Informations de base
                        'id' => $sheetPrice->id,
                        'material_id' => $sheetPrice->material_id,
                        
                        // Informations du matériau
                        'material' => [
                            'name' => $sheetPrice->material->name,
                            'slug' => $sheetPrice->material->slug,
                            'color_code' => $sheetPrice->material->color_code
                        ],

                        // Informations de la taille
                        'sheet_size' => [
                            'id' => $sheetPrice->sheetSize->id,
                            'designation' => $sheetPrice->sheetSize->designation,
                        ],
                        
                        // Données du prix
                        'thickness_mm' => $sheetPrice->thickness_mm,
                        'unit_price' => $sheetPrice->unit_price,
                        'active' => $sheetPrice->active,
                        
                        // Propriétés calculées (si elles existent dans le modèle)
                        'is_currently_valid' => $sheetPrice->is_currently_valid ?? $sheetPrice->active,
                        
                        // Dates au format ISO pour JavaScript
                        'effective_from' => $sheetPrice->effective_from->toISOString(),
                        'effective_until' => $sheetPrice->effective_until?->toISOString(),
                        
                        // Informations supplémentaires
                        'notes' => $sheetPrice->notes,
                        'created_at' => $sheetPrice->created_at->toISOString(),
                        'updated_at' => $sheetPrice->updated_at->toISOString(),
                    ]
                ], 201); // Status 201 Created
            } else {
                // REQUÊTE NORMALE - Redirection avec message de succès
                return redirect()
                    ->route('sheet-prices.show', $sheetPrice)
                    // ->with('success', "Prix feuille {$sheetPrice->material->name} {$sheetPrice->thickness_mm}mm créé avec succès.");
                    ->with('success', "Prix feuille {$sheetPrice->material->name} {$sheetPrice->thickness_mm}mm {$sheetPrice->sheetSize->designation} créé avec succès.");

            }

        } catch (\Illuminate\Database\QueryException $e) {
            // === GESTION SPÉCIFIQUE DES ERREURS DE BASE DE DONNÉES ===
            
            // Vérifier si c'est une violation de contrainte unique
            if ($e->getCode() == '23000') { // Code d'erreur SQL pour violation de contrainte
                // $errorMessage = 'Un prix existe déjà pour ce matériau avec cette épaisseur. Veuillez modifier le prix existant ou choisir une autre épaisseur.';
                $errorMessage = 'Un prix existe déjà pour ce matériau, cette taille et cette épaisseur.';

                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $errorMessage,
                        'errors' => [
                            'thickness_mm' => [$errorMessage]
                        ]
                    ], 422); // Status 422 Unprocessable Entity
                } else {
                    return back()
                        ->withInput()
                        ->withErrors(['thickness_mm' => $errorMessage]);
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
            
            // Log de l'erreur pour debugging (optionnel)
            Log::error('Erreur lors de la création du prix de feuille', [
                'error' => $e->getMessage(),
                'data' => $request->validated(),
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
     * Affiche les détails du prix de feuille spécifié.
     * Inclut l'historique des prix, la variation par rapport au prix précédent et les statistiques d'utilisation dans les devis.
     *
     * @param \App\Models\SheetPrice $sheetPrice L'instance du modèle SheetPrice à afficher.
     * @return \Illuminate\View\View La vue 'sheet-prices.show' avec les détails et les statistiques.
     */
    public function show(SheetPrice $sheetPrice): View
    {
        // Charge la relation 'material' pour le prix de feuille.
        // $sheetPrice->load('material');
        $sheetPrice->load(['material', 'sheetSize']);
        
        // Récupère l'historique des prix pour ce prix de feuille (matériau et épaisseur).
        $priceHistory = $sheetPrice->getPriceHistory();
        
        // Calcule la variation de prix par rapport au prix précédent.
        $priceVariation = $sheetPrice->getPriceVariation();
        
        // Calcule des statistiques d'utilisation de ce prix de feuille dans les lignes de devis.
        $usageStats = [
            'total_usage' => $sheetPrice->material->quoteLines() // Lignes de devis pour le matériau
                ->where('thickness_mm', $sheetPrice->thickness_mm) // Filtrées par l'épaisseur spécifique
                ->count(),
            'recent_usage' => $sheetPrice->material->quoteLines()
                ->where('thickness_mm', $sheetPrice->thickness_mm)
                ->whereHas('quote', function ($q) {
                    $q->where('created_at', '>=', now()->subDays(30)); // Utilisation récente (moins de 30 jours)
                })->count(),
            'total_revenue' => $sheetPrice->material->quoteLines()
                ->where('thickness_mm', $sheetPrice->thickness_mm)
                ->whereHas('quote', function ($q) {
                    $q->where('status', 'accepte'); // Revenu total des devis acceptés
                })->sum('sheet_subtotal') // Somme du sous-total des feuilles
        ];

        // Retourne la vue 'sheet-prices.show' en lui passant les données.
        return view('sheet-prices.show', compact('sheetPrice', 'priceHistory', 'priceVariation', 'usageStats'));
    }

    /**
     * Affiche le formulaire d'édition du prix de feuille spécifié.
     *
     * @param \App\Models\SheetPrice $sheetPrice L'instance du modèle SheetPrice à éditer.
     * @return \Illuminate\View\View La vue 'sheet-prices.edit' pour l'édition.
     */
    public function edit(SheetPrice $sheetPrice): View
    {
        // Charge la relation 'material' pour le prix de feuille.
        // $sheetPrice->load('material');
        $sheetPrice->load(['material', 'sheetSize']);
        
        // Retourne la vue 'sheet-prices.edit' en lui passant le prix de feuille à modifier.
        return view('sheet-prices.edit', compact('sheetPrice'));
    }

    /**
     * Met à jour le prix de feuille spécifié dans la base de données.
     * Valide les données de la requête avant la mise à jour.
     *
     * @param \Illuminate\Http\Request $request La requête HTTP contenant les données mises à jour du prix de feuille.
     * @param \App\Models\SheetPrice $sheetPrice L'instance du modèle SheetPrice à mettre à jour.
     * @return \Illuminate\Http\RedirectResponse Une redirection vers la page de détails du prix ou en arrière avec des erreurs.
     */
    
    public function update(SheetPriceRequest $request, SheetPrice $sheetPrice)
    {
        try {
            // Les données sont déjà validées par SheetPriceRequest
            $validated = $request->validated();

            // Sauvegarder les anciennes valeurs pour comparaison
            $oldValues = [
                'thickness_mm' => $sheetPrice->thickness_mm,
                'unit_price' => $sheetPrice->unit_price,
                'active' => $sheetPrice->active
            ];

            // Mettre à jour le prix de feuille avec les données validées
            $sheetPrice->update($validated);
            
            // Charger la relation matériau pour les réponses
            // $sheetPrice->load('material');
            $sheetPrice->load(['material', 'sheetSize']);

            // === GESTION DES RÉPONSES SELON LE TYPE DE REQUÊTE ===

            if ($request->expectsJson()) {
                // REQUÊTE AJAX - Retourner une réponse JSON structurée
                
                // Calculer les changements pour information
                $changes = [];
                if ($oldValues['thickness_mm'] != $sheetPrice->thickness_mm) {
                    $changes[] = "épaisseur: {$oldValues['thickness_mm']}mm → {$sheetPrice->thickness_mm}mm";
                }
                if ($oldValues['unit_price'] != $sheetPrice->unit_price) {
                    $changes[] = "prix: " . number_format($oldValues['unit_price']) . " → " . number_format($sheetPrice->unit_price) . " FCFA";
                }
                if ($oldValues['active'] != $sheetPrice->active) {
                    $changes[] = "statut: " . ($oldValues['active'] ? 'actif' : 'inactif') . " → " . ($sheetPrice->active ? 'actif' : 'inactif');
                }

                $changeText = !empty($changes) ? ' (' . implode(', ', $changes) . ')' : '';

                return response()->json([
                    'success' => true,
                    // 'message' => "Prix feuille {$sheetPrice->material->name} {$sheetPrice->thickness_mm}mm modifié avec succès{$changeText}.",
                    'message' => "Prix feuille {$sheetPrice->material->name} {$sheetPrice->thickness_mm}mm {$sheetPrice->sheetSize->designation} modifié avec succès{$changeText}.",

                    'price' => [
                        // Informations de base
                        'id' => $sheetPrice->id,
                        'material_id' => $sheetPrice->material_id,
                        
                        // Informations du matériau
                        'material' => [
                            'name' => $sheetPrice->material->name,
                            'slug' => $sheetPrice->material->slug,
                            'color_code' => $sheetPrice->material->color_code
                        ],
                        
                        // Informations de la taille
                        'sheet_size' => [
                            'id' => $sheetPrice->sheetSize->id,
                            'designation' => $sheetPrice->sheetSize->designation,
                        ],

                        // Données du prix
                        'thickness_mm' => $sheetPrice->thickness_mm,
                        'unit_price' => $sheetPrice->unit_price,
                        'active' => $sheetPrice->active,
                        
                        // Propriétés calculées (si elles existent dans le modèle)
                        'is_currently_valid' => $sheetPrice->is_currently_valid ?? $sheetPrice->active,
                        
                        // Dates au format ISO pour JavaScript
                        'effective_from' => $sheetPrice->effective_from->toISOString(),
                        'effective_until' => $sheetPrice->effective_until?->toISOString(),
                        
                        // Informations supplémentaires
                        'notes' => $sheetPrice->notes,
                        'created_at' => $sheetPrice->created_at->toISOString(),
                        'updated_at' => $sheetPrice->updated_at->toISOString()
                    ],
                    'changes' => $changes
                ], 200); // Status 200 OK
            } else {
                // REQUÊTE NORMALE - Redirection avec message de succès
                return redirect()
                    ->route('sheet-prices.show', $sheetPrice)
                    // ->with('success', "Prix feuille {$sheetPrice->material->name} {$sheetPrice->thickness_mm}mm modifié avec succès.");
                    ->with('success', "Prix feuille {$sheetPrice->material->name} {$sheetPrice->thickness_mm}mm {$sheetPrice->sheetSize->designation} modifié avec succès.");

            }

        } catch (\Illuminate\Database\QueryException $e) {
            // === GESTION SPÉCIFIQUE DES ERREURS DE BASE DE DONNÉES ===
            
            // Vérifier si c'est une violation de contrainte unique
            if ($e->getCode() == '23000') { // Code d'erreur SQL pour violation de contrainte
                // $errorMessage = 'Un prix existe déjà pour ce matériau avec cette épaisseur. Veuillez choisir une autre épaisseur.';
                $errorMessage = 'Un prix existe déjà pour ce matériau, cette taille et cette épaisseur.';

                
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $errorMessage,
                        'errors' => [
                            'thickness_mm' => [$errorMessage]
                        ]
                    ], 422); // Status 422 Unprocessable Entity
                } else {
                    return back()
                        ->withInput()
                        ->withErrors(['thickness_mm' => $errorMessage]);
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
            
            // Log de l'erreur pour debugging (optionnel)
            Log::error('Erreur lors de la modification du prix de feuille', [
                'error' => $e->getMessage(),
                'sheet_price_id' => $sheetPrice->id,
                'data' => $request->validated(),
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
     * Supprime le prix de feuille spécifié de la base de données.
     * Vérifie si le prix est utilisé dans des devis avant de le supprimer.
     *
     * @param \App\Models\SheetPrice $sheetPrice L'instance du modèle SheetPrice à supprimer.
     * @return \Illuminate\Http\RedirectResponse Une redirection vers la liste des prix ou en arrière avec des erreurs.
     */
   
    public function destroy(SheetPrice $sheetPrice)
    {
        try {
            // Vérifie le nombre de fois où ce prix est utilisé
            $usageCount = $sheetPrice->material->quoteLines()
                ->where('thickness_mm', $sheetPrice->thickness_mm)
                ->count();

            // Si le prix est utilisé, empêche la suppression
            if ($usageCount > 0) {
                // Pour les requêtes AJAX (depuis le modal)
                if (request()->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => "Impossible de supprimer ce prix car il est utilisé dans {$usageCount} devis existant(s).",
                        'usage_count' => $usageCount
                    ], 422);
                }
                
                // Pour les requêtes classiques
                return back()->with('error', 
                    'Impossible de supprimer ce prix car il est utilisé dans des devis existants.');
            }

            // Récupère les infos avant suppression
            $description = "{$sheetPrice->material->name} {$sheetPrice->thickness_mm}mm"; 
            $sheetPrice->delete();

            // Pour les requêtes AJAX (depuis le modal)
            if (request()->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Prix '{$description}' supprimé avec succès."
                ]);
            }

            // Pour les requêtes classiques
            return redirect()
                ->route('sheet-prices.index')
                ->with('success', "Prix '{$description}' supprimé avec succès.");

        } catch (\Exception $e) {
            // Gestion des erreurs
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
     * Affiche l'historique des prix pour un prix de feuille spécifique.
     *
     * @param \App\Models\SheetPrice $sheetPrice L'instance du modèle SheetPrice dont l'historique est demandé.
     * @return \Illuminate\View\View La vue 'sheet-prices.history' avec l'historique des prix.
     */
    public function history(SheetPrice $sheetPrice): View
    {
        // Récupère l'historique des prix pour ce prix de feuille.
        // La méthode 'getPriceHistory' est probablement définie dans le modèle SheetPrice.
        $history = $sheetPrice->getPriceHistory();
        
        // Retourne la vue 'sheet-prices.history' en lui passant le prix de feuille et son historique.
        return view('sheet-prices.history', compact('sheetPrice', 'history'));
    }

    /**
     * Met à jour plusieurs prix de feuilles en masse.
     * Valide les données de la requête pour chaque mise à jour.
     *
     * @param \Illuminate\Http\Request $request La requête HTTP contenant un tableau de mises à jour.
     * @return \Illuminate\Http\RedirectResponse Une redirection en arrière avec un message de succès ou d'erreur.
     */
    public function bulkUpdate(Request $request): RedirectResponse
    {
        // Valide les données pour la mise à jour en masse.
        // Chaque élément 'update' doit avoir un 'id', 'unit_price', 'active' et une 'effective_from' globale.
        $validated = $request->validate([
            'updates' => 'required|array|min:1',
            'updates.*.id' => 'required|exists:sheet_prices,id',
            'updates.*.unit_price' => 'required|numeric|min:0',
            'updates.*.active' => 'boolean', // 'active' peut être facultatif ici, si non fourni il sera true par défaut dans le update
            'effective_from' => 'nullable|date', // Date d'effectivité globale pour toutes les mises à jour
            'notes' => 'nullable|string|max:1000' // Notes globales pour toutes les mises à jour
        ]);

        try {
            $updateCount = 0;

            // Parcourt chaque élément de mise à jour.
            foreach ($validated['updates'] as $update) {
                // Trouve le prix de feuille par son ID.
                $sheetPrice = SheetPrice::find($update['id']);
                
                if ($sheetPrice) {
                    // Met à jour le prix de feuille avec les nouvelles valeurs.
                    // 'active' est par défaut à true si non fourni dans l'élément d'update.
                    $sheetPrice->update([
                        'unit_price' => $update['unit_price'],
                        'active' => $update['active'] ?? true, 
                        'effective_from' => $validated['effective_from'],
                        'notes' => $validated['notes']
                    ]);
                    $updateCount++; // Incrémente le compteur de mises à jour réussies.
                }
            }

            // Redirige en arrière avec un message de succès indiquant le nombre de prix mis à jour.
            return back()->with('success', "{$updateCount} prix mis à jour avec succès.");

        } catch (\Exception $e) {
            // En cas d'erreur, redirige en arrière avec un message d'erreur.
            return back()->with('error', 'Erreur lors de la mise à jour: ' . $e->getMessage());
        }
    }

    /**
     * Récupère les données de tarification pour les appels API/AJAX.
     * Peut récupérer un prix spécifique pour un matériau et une épaisseur, ou tous les prix actifs d'un matériau.
     *
     * @param \Illuminate\Http\Request $request La requête HTTP contenant 'material_id' et optionnellement 'thickness'.
     * @return \Illuminate\Http\JsonResponse Une réponse JSON avec les données de tarification.
     */
    public function getPricing(Request $request): JsonResponse
    {
        // Valide les paramètres nécessaires : 'material_id' est requis et 'thickness' est optionnel.
        $validated = $request->validate([
            'material_id' => 'required|exists:materials,id',
            'thickness' => 'nullable|numeric|min:0.1'
        ]);

        // Si une épaisseur est spécifiée, recherche un prix de feuille spécifique.
        if (isset($validated['thickness'])) {
            // Utilise le scope 'forMaterialAndThickness' pour trouver le prix correspondant.
            // Filtre par les prix actifs et valides à la date actuelle.
            $price = SheetPrice::forMaterialAndThickness(
                $validated['material_id'], 
                $validated['thickness']
            )->active()->validAt()->first();

            // Retourne le prix trouvé en format JSON.
            return response()->json($price);
        }

        // Si aucune épaisseur n'est spécifiée, récupère tous les prix actifs et valides pour le matériau.
        $prices = SheetPrice::where('material_id', $validated['material_id'])
            ->active()
            ->validAt()
            ->orderedByThickness()
            ->get();

        // Retourne la collection de prix en format JSON.
        return response()->json($prices);
    }

    /**
     * Gère l'importation des prix des feuilles à partir d'un fichier (Excel/CSV).
     * Actuellement, c'est un placeholder pour une future fonctionnalité d'import.
     *
     * @param \Illuminate\Http\Request $request La requête HTTP contenant le fichier à importer et le 'material_id'.
     * @return \Illuminate\Http\RedirectResponse Une redirection en arrière avec un message de succès ou d'erreur.
     */
    public function import(Request $request): RedirectResponse
    {
        // Valide le fichier (doit être xlsx ou csv) et le 'material_id'.
        $validated = $request->validate([
            'file' => 'required|file|mimes:xlsx,csv',
            'material_id' => 'required|exists:materials,id'
        ]);

        try {
            // Le code d'importation réel (par exemple, en utilisant Laravel Excel) serait implémenté ici.
            // Exemple commenté : Excel::import(new SheetPricesImport($validated['material_id']), $request->file('file'));

            // Retourne une redirection avec un message de succès.
            return back()->with('success', 'Prix importés avec succès.');

        } catch (\Exception $e) {
            // En cas d'erreur, redirige en arrière avec un message d'erreur.
            return back()->with('error', 'Erreur lors de l\'import: ' . $e->getMessage());
        }
    }

    /**
     * Analyse les variations de prix pour un matériau donné.
     * Calcule le nombre total de variations et l'augmentation moyenne en pourcentage.
     *
     * @param \App\Models\Material $material L'instance du modèle Material à analyser.
     * @return array Un tableau contenant l'analyse des variations de prix.
     */
    private function analyzePriceVariations(Material $material): array
    {
        // Récupère les prix de feuilles actifs pour le matériau.
        $currentPrices = $material->activeSheetPrices;
        $analysis = [
            'total_variations' => 0, // Compteur du nombre total de variations détectées
            'average_increase' => 0, // Augmentation moyenne en pourcentage
            'price_trends' => [] // Détails des variations de prix par épaisseur
        ];

        // Parcourt chaque prix de feuille actuel pour analyser les variations.
        foreach ($currentPrices as $price) {
            // Récupère la variation de prix pour ce prix spécifique.
            // La méthode 'getPriceVariation' est probablement définie dans le modèle SheetPrice.
            $variation = $price->getPriceVariation();
            // Si une variation précédente existe, l'ajoute à l'analyse.
            if ($variation['has_previous']) {
                $analysis['total_variations']++;
                $analysis['price_trends'][] = [
                    'thickness' => $price->thickness_mm,
                    'variation' => $variation
                ];
            }
        }

        // Calcule l'augmentation moyenne si des variations ont été trouvées.
        if ($analysis['total_variations'] > 0) {
            // Somme de tous les changements en pourcentage.
            $totalChange = array_sum(array_column($analysis['price_trends'], 'variation.percentage_change'));
            // Calcule la moyenne.
            $analysis['average_increase'] = $totalChange / $analysis['total_variations'];
        }

        // Retourne le tableau d'analyse.
        return $analysis;
    }














    /**
 * Actions en lot pour les prix de feuilles
 */
public function bulkAction(Request $request)
{
    $request->validate([
        'action' => 'required|in:delete,activate,deactivate,export',
        'ids' => 'required|array|min:1',
        'ids.*' => 'exists:sheet_prices,id'
    ]);

    $action = $request->input('action');
    $ids = $request->input('ids');
    
    try {
        switch ($action) {
            case 'delete':
                return $this->bulkDelete($ids, $request);
            case 'activate':
                return $this->bulkActivate($ids, $request);
            case 'deactivate':
                return $this->bulkDeactivate($ids, $request);
            case 'export':
                return $this->bulkExport($ids, $request);
            default:
                throw new \InvalidArgumentException('Action non supportée');
        }
    } catch (\Exception $e) {
        Log::error('Erreur lors de l\'action en lot', [
            'action' => $action,
            'ids' => $ids,
            'error' => $e->getMessage(),
            'user_id' => auth()->id()
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'exécution de l\'action: ' . $e->getMessage()
            ], 500);
        }

        return back()->with('error', 'Erreur lors de l\'exécution de l\'action: ' . $e->getMessage());
    }
}

/**
 * Suppression en lot
 */
private function bulkDelete(array $ids, Request $request)
{
    $deleted = SheetPrice::whereIn('id', $ids)->delete();
    
    $message = "Suppression réussie de {$deleted} prix de feuille(s).";
    
    if ($request->expectsJson()) {
        return response()->json([
            'success' => true,
            'message' => $message,
            'deleted_count' => $deleted,
            'deleted_ids' => $ids
        ]);
    }
    
    return back()->with('success', $message);
}

/**
 * Activation en lot
 */
private function bulkActivate(array $ids, Request $request)
{
    $updated = SheetPrice::whereIn('id', $ids)
        ->where('active', false)
        ->update(['active' => true]);
    
    $message = "Activation réussie de {$updated} prix de feuille(s).";
    
    if ($request->expectsJson()) {
        return response()->json([
            'success' => true,
            'message' => $message,
            'updated_count' => $updated,
            'updated_ids' => $ids
        ]);
    }
    
    return back()->with('success', $message);
}

/**
 * Désactivation en lot
 */
private function bulkDeactivate(array $ids, Request $request)
{
    $updated = SheetPrice::whereIn('id', $ids)
        ->where('active', true)
        ->update(['active' => false]);
    
    $message = "Désactivation réussie de {$updated} prix de feuille(s).";
    
    if ($request->expectsJson()) {
        return response()->json([
            'success' => true,
            'message' => $message,
            'updated_count' => $updated,
            'updated_ids' => $ids
        ]);
    }
    
    return back()->with('success', $message);
}

/**
 * Export en lot
 */
private function bulkExport(array $ids, Request $request)
{
    $sheetPrices = SheetPrice::with('material')
        ->whereIn('id', $ids)
        ->orderBy('material_id')
        ->orderBy('thickness_mm')
        ->get();

    if ($request->expectsJson()) {
        // Pour une requête AJAX, retourner les données JSON
        $exportData = $sheetPrices->map(function ($price) {
            return [
                'id' => $price->id,
                'material_name' => $price->material->name,
                'material_slug' => $price->material->slug,
                'thickness_mm' => $price->thickness_mm,
                'unit_price' => $price->unit_price,
                'price_per_m2' => round($price->unit_price / 2, 2),
                'active' => $price->active ? 'Actif' : 'Inactif',
                'effective_from' => $price->effective_from->format('Y-m-d'),
                'effective_until' => $price->effective_until?->format('Y-m-d') ?? 'Permanent',
                'notes' => $price->notes ?? '',
                'created_at' => $price->created_at->format('Y-m-d H:i:s')
            ];
        });

        return response()->json([
            'success' => true,
            'message' => "Export de {$sheetPrices->count()} prix préparé.",
            'data' => $exportData,
            'filename' => 'prix_feuilles_' . now()->format('Y-m-d_H-i-s') . '.json'
        ]);
    }

    // Pour une requête normale, générer un fichier CSV
    $headers = [
        'Content-Type' => 'text/csv',
        'Content-Disposition' => 'attachment; filename="prix_feuilles_' . now()->format('Y-m-d_H-i-s') . '.csv"',
    ];

    $callback = function() use ($sheetPrices) {
        $file = fopen('php://output', 'w');
        
        // En-têtes CSV
        fputcsv($file, [
            'ID',
            'Matériau',
            'Slug Matériau',
            'Épaisseur (mm)',
            'Prix Unitaire (FCFA)',
            'Prix au m² (FCFA)',
            'Statut',
            'Date début',
            'Date fin',
            'Notes',
            'Créé le'
        ]);

        // Données
        foreach ($sheetPrices as $price) {
            fputcsv($file, [
                $price->id,
                $price->material->name,
                $price->material->slug,
                $price->thickness_mm,
                $price->unit_price,
                round($price->unit_price / 2, 2),
                $price->active ? 'Actif' : 'Inactif',
                $price->effective_from->format('Y-m-d'),
                $price->effective_until?->format('Y-m-d') ?? 'Permanent',
                $price->notes ?? '',
                $price->created_at->format('Y-m-d H:i:s')
            ]);
        }

        fclose($file);
    };

    return response()->stream($callback, 200, $headers);
}
}
