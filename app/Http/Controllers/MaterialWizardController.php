<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\SheetSize;
use App\Models\SheetPrice;
use App\Models\CuttingFee;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class MaterialWizardController extends Controller
{
    /**
     * Page unique de configuration
     */
    public function index(): View
    {
        $materials = Material::active()->ordered()->get();
        $sheetSizes = SheetSize::where('active', true)
            ->orderBy('designation')
            ->get();
        $standardThicknesses = [0.8, 1, 1.2, 1.5, 1.7, 2, 3, 4, 5, 6, 7, 8, 8.9, 10, 12, 15];
        
        return view('materials.wizard.index', compact(
            'materials', 
            'sheetSizes', 
            'standardThicknesses'
        ));
    }

    /**
     * Vérification unicité en temps réel
     */
    public function checkUniqueness(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'material_id' => 'required|exists:materials,id',
            'size_id' => 'required|exists:sheet_sizes,id',
            'thickness' => 'required|numeric|min:0.1|max:50'
        ]);

        $exists = SheetPrice::where('material_id', $validated['material_id'])
            ->where('size_id', $validated['size_id'])
            ->where('thickness_mm', $validated['thickness'])
            ->exists();

        return response()->json([
            'exists' => $exists,
            'message' => $exists ? 
                'Prix déjà configuré pour cette combinaison' : 
                'Combinaison disponible'
        ]);
    }

    /**
     * Création directe de toute la configuration
     */
    public function create(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'material_id' => 'required|exists:materials,id',
                'size_id' => 'required|exists:sheet_sizes,id',
                'pricing_data' => 'required|array|min:1',
                'pricing_data.*.thickness' => 'required|numeric|min:0.1|max:50|distinct',
                'pricing_data.*.sheet_price' => 'required|numeric|min:0',
                'pricing_data.*.cutting_fee' => 'required|numeric|min:0',
                'pricing_data.*.active' => 'boolean'
            ]);

            // Vérifier que le matériau et la taille existent et sont actifs
            $material = Material::where('id', $validated['material_id'])
                ->where('active', true)
                ->first();
                
            $sheetSize = SheetSize::where('id', $validated['size_id'])
                ->where('active', true)
                ->first();

            if (!$material || !$sheetSize) {
                return response()->json([
                    'success' => false,
                    'message' => 'Matériau ou taille sélectionné(e) non disponible'
                ], 422);
            }

            // Vérifier l'unicité des combinaisons
            $existingPrices = [];
            foreach ($validated['pricing_data'] as $pricing) {
                $exists = SheetPrice::where('material_id', $validated['material_id'])
                    ->where('size_id', $validated['size_id'])
                    ->where('thickness_mm', $pricing['thickness'])
                    ->exists();
                    
                if ($exists) {
                    $existingPrices[] = $pricing['thickness'] . 'mm';
                }
            }

            if (!empty($existingPrices)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Prix déjà existants pour les épaisseurs : ' . implode(', ', $existingPrices)
                ], 422);
            }

            DB::beginTransaction();

            // Création des prix de feuilles
            $sheetPricesCreated = 0;
            foreach ($validated['pricing_data'] as $pricing) {
                SheetPrice::create([
                    'material_id' => $validated['material_id'],
                    'size_id' => $validated['size_id'],
                    'thickness_mm' => $pricing['thickness'],
                    'unit_price' => $pricing['sheet_price'],
                    'active' => $pricing['active'] ?? true,
                    'effective_from' => now(),
                    'notes' => 'Créé via wizard'
                ]);
                $sheetPricesCreated++;
            }

            // Création des forfaits de découpe
            $cuttingFeesCreated = $this->createCuttingFees(
                $validated['material_id'], 
                $validated['pricing_data']
            );

            DB::commit();

            Log::info('Configuration prix créée', [
                'material_id' => $material->id,
                'material_name' => $material->name,
                'size_id' => $sheetSize->id,
                'size_designation' => $sheetSize->designation,
                'thicknesses_count' => count($validated['pricing_data']),
                'user_id' => auth()->id()
            ]);

            return response()->json([
                'success' => true,
                'message' => "✅ Configuration créée pour '{$material->name}' - {$sheetSize->designation}!",
                'data' => [
                    'material' => $material->only(['id', 'name']),
                    'sheet_size' => $sheetSize->only(['id', 'designation']),
                    'statistics' => [
                        'sheet_prices_created' => $sheetPricesCreated,
                        'cutting_fees_created' => $cuttingFeesCreated
                    ]
                ]
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreurs de validation détectées',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Erreur création configuration prix', [
                'error' => $e->getMessage(),
                'data' => $validated ?? []
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création : ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Création optimisée des forfaits de découpe
     */
    private function createCuttingFees(int $materialId, array $pricingData): int
    {
        // Groupement des épaisseurs par forfait identique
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
}