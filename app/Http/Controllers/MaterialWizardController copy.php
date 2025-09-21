<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\SheetPrice;
use App\Models\CuttingFee;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class MaterialWizardController extends Controller
{
    /**
     * ✅ Page unique du wizard - SPA
     * Toutes les étapes sont dans la même vue
     */
    public function index(): View
    {
        // dd('nexus team');
        // Épaisseurs standards communes
        $standardThicknesses = [0.8, 1, 1.2, 1.5, 1.7, 2, 3, 4, 5, 6, 7, 8, 8.9, 10, 12, 15];
        
        // Récupération des données de session si disponibles (navigation retour)
        $sessionData = [
            'material' => session('wizard_material', [
                'name' => '',
                'slug' => '',
                'description' => '',
                'color_code' => '#4A5568',
                'sort_order' => 0
            ]),
            'pricing' => session('wizard_pricing', [])
        ];
        // dd('nexus');
        return view('materials.wizard.index', compact('standardThicknesses', 'sessionData'));
    }

    /**
     * ✅ Validation étape 1 - AJAX uniquement
     * Pas de redirection, juste validation + stockage session
     */
    public function validateStep1(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:100|unique:materials,name',
                'slug' => 'nullable|string|max:100|unique:materials,slug',
                'description' => 'nullable|string|max:500',
                'color_code' => 'nullable|string|size:7|regex:/^#[0-9A-Fa-f]{6}$/',
                'sort_order' => 'integer|min:0'
            ]);

            // Génération automatique du slug si vide
            if (empty($validated['slug'])) {
                $validated['slug'] = Str::slug($validated['name']);
                
                $originalSlug = $validated['slug'];
                $counter = 1;
                while (Material::where('slug', $validated['slug'])->exists()) {
                    $validated['slug'] = $originalSlug . '-' . $counter;
                    $counter++;
                }
            }

            // Valeurs par défaut
            $validated['color_code'] = $validated['color_code'] ?? '#4A5568';
            $validated['sort_order'] = $validated['sort_order'] ?? 0;

            // ✅ Stockage en session pour persistance
            session(['wizard_material' => $validated]);

            return response()->json([
                'success' => true,
                'message' => 'Étape 1 validée',
                'data' => $validated
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreurs de validation détectées',
                'errors' => $e->errors()
            ], 422);
        }
    }

    /**
     * ✅ Validation étape 2 - AJAX uniquement
     */
    public function validateStep2(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'pricing_data' => 'required|array|min:1',
                'pricing_data.*.thickness' => 'required|numeric|min:0.1|max:50|distinct',
                'pricing_data.*.sheet_price' => 'required|numeric|min:0',
                'pricing_data.*.cutting_fee' => 'required|numeric|min:0',
                'pricing_data.*.active' => 'boolean'
            ]);

            // ✅ Stockage en session
            session(['wizard_pricing' => $validated['pricing_data']]);

            // Calculs de synthèse pour étape 3
            $summary = $this->calculateSummary($validated['pricing_data']);

            return response()->json([
                'success' => true,
                'message' => 'Étape 2 validée',
                'data' => $validated['pricing_data'],
                'summary' => $summary
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreurs de validation détectées',
                'errors' => $e->errors()
            ], 422);
        }
    }

    /**
     * ✅ Finalisation du wizard - Création en base
     */
    public function complete(Request $request): JsonResponse
    {
        $materialData = session('wizard_material');
        $pricingData = session('wizard_pricing');
        
        if (!$materialData || !$pricingData) {
            return response()->json([
                'success' => false,
                'message' => 'Données du wizard incomplètes'
            ], 400);
        }

        DB::beginTransaction();
        
        try {
            // 1. Création du matériau
            $materialData['active'] = true;
            $material = Material::create($materialData);

            // 2. Création des prix de feuilles
            $sheetPricesCreated = 0;
            foreach ($pricingData as $pricing) {
                SheetPrice::create([
                    'material_id' => $material->id,
                    'thickness_mm' => $pricing['thickness'],
                    'unit_price' => $pricing['sheet_price'],
                    'active' => $pricing['active'] ?? true,
                    'effective_from' => now(),
                    'notes' => 'Créé via wizard'
                ]);
                $sheetPricesCreated++;
            }

            // 3. Création des forfaits de découpe (groupés par prix identique)
            $cuttingFeesCreated = $this->createCuttingFees($material->id, $pricingData);

            DB::commit();

            // ✅ Nettoyage de la session
            session()->forget(['wizard_material', 'wizard_pricing']);

            Log::info('Matériau créé via wizard SPA', [
                'material_id' => $material->id,
                'material_name' => $material->name,
                'thicknesses_count' => count($pricingData),
                'user_id' => auth()->id()
            ]);
 
            return response()->json([
                'success' => true,
                'message' => "✅ Matériau '{$material->name}' créé avec succès !",
                'redirect' => route('materials.show', $material),
                'material' => [
                    'id' => $material->id,
                    'name' => $material->name,
                    'slug' => $material->slug
                ],
                'statistics' => [
                    'sheet_prices_created' => $sheetPricesCreated,
                    'cutting_fees_created' => $cuttingFeesCreated
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Erreur création matériau wizard SPA', [
                'error' => $e->getMessage(),
                'material_data' => $materialData,
                'pricing_data' => $pricingData
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création : ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * ✅ Validation en temps réel pour les champs
     */
    public function validateField(Request $request): JsonResponse
    {
        $field = $request->input('field');
        $value = $request->input('value');

        try {
            switch ($field) {
                case 'name':
                    $exists = Material::where('name', $value)->exists();
                    return response()->json([
                        'valid' => !$exists,
                        'message' => $exists ? 'Ce nom de matériau existe déjà' : '✓ Nom disponible'
                    ]);

                case 'slug':
                    $exists = Material::where('slug', $value)->exists();
                    return response()->json([
                        'valid' => !$exists,
                        'message' => $exists ? 'Ce slug existe déjà' : '✓ Slug disponible'
                    ]);

                default:
                    return response()->json(['valid' => true, 'message' => '']);
            }
        } catch (\Exception $e) {
            return response()->json([
                'valid' => false,
                'message' => 'Erreur de validation'
            ]);
        }
    }

    /**
     * ✅ Récupération données session - pour rechargement page
     */
    public function getSessionData(): JsonResponse
    {
        return response()->json([
            'material' => session('wizard_material'),
            'pricing' => session('wizard_pricing')
        ]);
    }

    /**
     * ✅ Sauvegarde progressive des données - AJAX
     */
    public function saveProgress(Request $request): JsonResponse
    {
        $step = $request->input('step');
        $data = $request->input('data');

        try {
            switch ($step) {
                case 1:
                    session(['wizard_material' => $data]);
                    break;
                case 2:
                    session(['wizard_pricing' => $data]);
                    break;
            }

            return response()->json([
                'success' => true,
                'message' => 'Progression sauvegardée'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur de sauvegarde'
            ], 500);
        }
    }

    /**
     * ✅ Annulation et nettoyage
     */
    public function cancel(): RedirectResponse
    {
        session()->forget(['wizard_material', 'wizard_pricing']);
        
        return redirect()->route('materials.index')
            ->with('info', 'Création de matériau annulée');
    }

    /**
     * Création optimisée des forfaits de découpe
     */
    private function createCuttingFees(int $materialId, array $pricingData): int
    {
        // Groupement des épaisseurs par forfait identique pour optimiser
        $groupedByFee = [];
        foreach ($pricingData as $pricing) {
            $fee = $pricing['cutting_fee'];
            if (!isset($groupedByFee[$fee])) {
                $groupedByFee[$fee] = [];
            }
            $groupedByFee[$fee][] = $pricing['thickness'];
        }

        $count = 0;
        foreach ($groupedByFee as $fee => $thicknesses) {
            sort($thicknesses);
            CuttingFee::create([
                'material_id' => $materialId,
                'thickness_from' => min($thicknesses),
                'thickness_to' => max($thicknesses),
                'fee_amount' => $fee,
                'active' => true,
                'effective_from' => now(),
                'notes' => 'Créé via wizard'
            ]);
            $count++;
        }

        return $count;
    }

    /**
     * Calcul des statistiques pour l'étape 3
     */
    private function calculateSummary(array $pricingData): array
    {
        if (empty($pricingData)) {
            return [
                'total_thicknesses' => 0,
                'price_range' => ['min' => 0, 'max' => 0],
                'cutting_range' => ['min' => 0, 'max' => 0],
                'total_estimated_value' => 0
            ];
        }

        $sheetPrices = array_column($pricingData, 'sheet_price');
        $cuttingFees = array_column($pricingData, 'cutting_fee');

        return [
            'total_thicknesses' => count($pricingData),
            'price_range' => [
                'min' => min($sheetPrices),
                'max' => max($sheetPrices)
            ],
            'cutting_range' => [
                'min' => min($cuttingFees),
                'max' => max($cuttingFees)
            ],
            'total_estimated_value' => array_sum($sheetPrices) + array_sum($cuttingFees)
        ];
    }
}