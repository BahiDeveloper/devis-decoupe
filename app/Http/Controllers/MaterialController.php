<?php

namespace App\Http\Controllers;

use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MaterialController extends Controller
{
    /**
     * Affiche la liste des matériaux (VERSION ALPINE.JS)
     * 
     * Plus de pagination serveur, toutes les données sont chargées
     * et gérées côté client par Alpine.js
     */
    public function index(Request $request): View
    {
        // Charger TOUS les matériaux avec leurs compteurs
        // (plus de pagination serveur, Alpine.js s'en charge)
        $materials = Material::withCounts()
                            ->with(['sheetPrices', 'cuttingFees']) // Pour les relations si nécessaire
                            ->ordered()
                            ->get();

        // Statistiques pour le dashboard
        $stats = [
            'total_materials' => $materials->count(),
            'active_materials' => $materials->where('active', true)->count(),
            'with_complete_pricing' => $materials->filter(fn($m) => $m->hasPricing())->count(),
            'with_sheet_prices' => $materials->where('sheet_prices_count', '>', 0)->count(),
            'with_cutting_fees' => $materials->where('cutting_fees_count', '>', 0)->count(),
        ];

        return view('materials.index', compact('materials', 'stats'));
    }

    /**
     * Créer un nouveau matériau (AJAX)
     */
    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:100', 'unique:materials,name'],
                'slug' => ['nullable', 'string', 'max:100', 'unique:materials,slug'],
                'description' => ['nullable', 'string', 'max:500'],
                'color_code' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
                'active' => ['boolean'],
                'sort_order' => ['integer', 'min:0']
            ]);

            // Auto-génération du slug si non fourni
            if (empty($validated['slug'])) {
                $validated['slug'] = Str::slug($validated['name']);
                
                // Vérifier l'unicité du slug généré
                $originalSlug = $validated['slug'];
                $counter = 1;
                while (Material::where('slug', $validated['slug'])->exists()) {
                    $validated['slug'] = $originalSlug . '-' . $counter;
                    $counter++;
                }
            }

            // Valeurs par défaut
            $validated['active'] = $validated['active'] ?? true;
            $validated['sort_order'] = $validated['sort_order'] ?? 0;

            $material = Material::create($validated);
            
            // Recharger avec les compteurs pour Alpine.js
            $material = Material::withCounts()->find($material->id);

            return response()->json([
                'success' => true,
                'message' => 'Matériau créé avec succès !',
                'material' => $material->toAlpineFormat()
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Données invalides.',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création du matériau : ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Afficher un matériau spécifique
     */
    // public function show(Material $material): View
    // {
    //     $material->load(['sheetPrices', 'cuttingFees', 'quoteLines']);
        
    //     return view('materials.show', compact('material'));
    // }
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
     * Mettre à jour un matériau (AJAX)
     */
    public function update(Request $request, Material $material): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:100', Rule::unique('materials')->ignore($material->id)],
                'slug' => ['nullable', 'string', 'max:100', Rule::unique('materials')->ignore($material->id)],
                'description' => ['nullable', 'string', 'max:500'],
                'color_code' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
                'active' => ['boolean'],
                'sort_order' => ['integer', 'min:0']
            ]);

            // Auto-génération du slug si nécessaire
            if (empty($validated['slug'])) {
                $validated['slug'] = Str::slug($validated['name']);
            }

            // Vérifier l'unicité du slug si il a changé
            if ($validated['slug'] !== $material->slug) {
                $originalSlug = $validated['slug'];
                $counter = 1;
                while (Material::where('slug', $validated['slug'])->where('id', '!=', $material->id)->exists()) {
                    $validated['slug'] = $originalSlug . '-' . $counter;
                    $counter++;
                }
            }

            $material->update($validated);
            
            // Recharger avec les compteurs
            $material = Material::withCounts()->find($material->id);

            return response()->json([
                'success' => true,
                'message' => 'Matériau modifié avec succès !',
                'material' => $material->toAlpineFormat()
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Données invalides.',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la modification : ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Supprimer un matériau (AJAX)
     */
    public function destroy(Material $material): JsonResponse
    {
        try {
            // Vérifier si le matériau peut être supprimé
            $deletionInfo = $material->getDeletionInfo();
            
            if (!$deletionInfo['can_delete']) {
                return response()->json([
                    'success' => false,
                    'message' => $deletionInfo['blocking_reason'],
                    'usage_count' => $deletionInfo['usage_count']
                ], 400);
            }

            $materialName = $material->name;
            $material->delete();

            return response()->json([
                'success' => true,
                'message' => "Le matériau \"{$materialName}\" a été supprimé avec succès."
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression : ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Basculer le statut actif/inactif d'un matériau (AJAX)
     */
    public function toggleStatus(Material $material): JsonResponse
    {
        try {
            $material->update(['active' => !$material->active]);
            
            // Recharger avec les compteurs
            $material = Material::withCounts()->find($material->id);

            return response()->json([
                'success' => true,
                'message' => $material->active ? 
                    'Matériau activé avec succès.' : 
                    'Matériau désactivé avec succès.',
                'material' => $material->toAlpineFormat()
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du changement de statut : ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Actions groupées sur plusieurs matériaux (AJAX)
     */
    public function bulkAction(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'action' => ['required', 'string', 'in:activate,deactivate,delete'],
                'materials' => ['required', 'array', 'min:1'],
                'materials.*' => ['integer', 'exists:materials,id']
            ]);

            $materials = Material::whereIn('id', $validated['materials'])->get();
            $count = $materials->count();

            if ($count === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Aucun matériau trouvé.'
                ], 400);
            }

            switch ($validated['action']) {
                case 'activate':
                    Material::whereIn('id', $validated['materials'])->update(['active' => true]);
                    $message = "{$count} matériau(x) activé(s) avec succès.";
                    break;

                case 'deactivate':
                    Material::whereIn('id', $validated['materials'])->update(['active' => false]);
                    $message = "{$count} matériau(x) désactivé(s) avec succès.";
                    break;

                case 'delete':
                    // Vérifier que tous les matériaux peuvent être supprimés
                    $blockedMaterials = [];
                    foreach ($materials as $material) {
                        if (!$material->canBeDeleted()) {
                            $blockedMaterials[] = $material->name;
                        }
                    }

                    if (!empty($blockedMaterials)) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Impossible de supprimer certains matériaux car ils sont utilisés dans des devis : ' . 
                                        implode(', ', $blockedMaterials)
                        ], 400);
                    }

                    Material::whereIn('id', $validated['materials'])->delete();
                    $message = "{$count} matériau(x) supprimé(s) avec succès.";
                    break;
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'affected_count' => $count
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Données invalides.',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'opération groupée : ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * API pour récupérer les matériaux (utilisé par d'autres composants)
     */
    public function api(Request $request): JsonResponse
    {
        $query = Material::withCounts();

        // Filtres optionnels
        if ($request->filled('active')) {
            $query->where('active', $request->boolean('active'));
        }

        if ($request->filled('search')) {
            $query->search($request->input('search'));
        }

        if ($request->filled('has_pricing')) {
            $query->filterByPricing($request->input('has_pricing'));
        }

        $materials = $query->ordered()->get();

        return response()->json([
            'success' => true,
            'materials' => $materials->map->toAlpineFormat(),
            'count' => $materials->count()
        ]);
    }
}