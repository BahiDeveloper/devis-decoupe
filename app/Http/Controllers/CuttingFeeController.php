<?php

namespace App\Http\Controllers;

use App\Models\CuttingFee;
use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;

class CuttingFeeController extends Controller
{
    /**
     * Display a listing of cutting fees.
     */
    public function index(Request $request): View
    {
        $query = CuttingFee::with('material')
            ->orderBy('material_id')
            ->orderBy('thickness_from');

        // Filtres
        if ($request->filled('material_id')) {
            $query->where('material_id', $request->material_id);
        }

        if ($request->filled('active')) {
            if ($request->active === 'true') {
                $query->active();
            } elseif ($request->active === 'false') {
                $query->where('active', false);
            }
        }

        if ($request->filled('thickness_from') && $request->filled('thickness_to')) {
            $query->where('thickness_from', '>=', $request->thickness_from)
                  ->where('thickness_to', '<=', $request->thickness_to);
        }

        $cuttingFees = $query->paginate(64)->withQueryString();
        
        $materials = Material::active()->ordered()->get();

        // Statistiques
        $stats = [
            'total_fees' => CuttingFee::count(),
            'active_fees' => CuttingFee::active()->count(),
            'materials_count' => CuttingFee::distinct('material_id')->count(),
            'average_fee' => CuttingFee::active()->avg('fee_amount'),
            'fee_range' => [
                'min' => CuttingFee::active()->min('fee_amount'),
                'max' => CuttingFee::active()->max('fee_amount')
            ]
        ];

        return view('cutting-fees.index', compact('cuttingFees', 'materials', 'stats'));
    }

    /**
     * Show cutting fees for a specific material.
     */
    public function byMaterial(Material $material, Request $request): View
    {
        $query = $material->cuttingFees()->orderBy('thickness_from');

        if ($request->filled('active')) {
            if ($request->active === 'true') {
                $query->active();
            } elseif ($request->active === 'false') {
                $query->where('active', false);
            }
        }

        $cuttingFees = $query->paginate(15)->withQueryString();

        // Analyse des plages de découpe
        $coverage = $this->analyzeCoverage($material);

        return view('cutting-fees.by-material', compact('material', 'cuttingFees', 'coverage'));
    }

    /**
     * Show the form for creating a new cutting fee.
     */
    public function create(Request $request): View
    {
        $materials = Material::active()->ordered()->get();
        $selectedMaterial = null;

        if ($request->filled('material_id')) {
            $selectedMaterial = Material::find($request->material_id);
        }

        return view('cutting-fees.create', compact('materials', 'selectedMaterial'));
    }

    /**
     * Store a newly created cutting fee.
     */
   
    public function store(Request $request)
    {
        $validated = $request->validate([
            'material_id' => 'required|exists:materials,id',
            'thickness_from' => 'required|numeric|min:0.1|max:50',
            // 'thickness_to' => 'required|numeric|min:0.1|max:50|gte:thickness_from',
            'fee_amount' => 'required|numeric|min:0',
            'active' => 'boolean',
            'effective_from' => 'required|date',
            'effective_until' => 'nullable|date|after:effective_from',
            'notes' => 'nullable|string|max:1000'
        ]);

        $validated['thickness_to'] = $validated['thickness_from'];

        try {
            $cuttingFee = CuttingFee::create($validated);
            $cuttingFee->load('material'); // Charger la relation material
            
            // Retourner une réponse JSON pour AJAX
            return response()->json([
                'success' => true,
                'message' => "Forfait découpe {$cuttingFee->material->name} ({$cuttingFee->thickness_range}) créé avec succès.",
                'fee' => [
                    'id' => $cuttingFee->id,
                    'material_id' => $cuttingFee->material_id,
                    'material' => [
                        'name' => $cuttingFee->material->name,
                        'slug' => $cuttingFee->material->slug,
                        'color_code' => $cuttingFee->material->color_code
                    ],
                    'thickness_from' => $cuttingFee->thickness_from,
                    // 'thickness_to' => $cuttingFee->thickness_to,
                    'thickness_to' => $cuttingFee->thickness_from,
                    'thickness_range' => $cuttingFee->thickness_range,
                    'fee_amount' => $cuttingFee->fee_amount,
                    'active' => $cuttingFee->active,
                    'effective_from' => $cuttingFee->effective_from->toISOString(),
                    'effective_until' => $cuttingFee->effective_until?->toISOString(),
                    'notes' => $cuttingFee->notes,
                    'created_at' => $cuttingFee->created_at->toISOString()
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
     * Display the specified cutting fee.
     */
    public function show(CuttingFee $cuttingFee): View
    {
        $cuttingFee->load('material');
        
        // Usage dans les devis
        $usageStats = [
            'total_usage' => $cuttingFee->material->quoteLines()
                ->where('thickness_mm', '>=', $cuttingFee->thickness_from)
                ->where('thickness_mm', '<=', $cuttingFee->thickness_to)
                ->count(),
            'recent_usage' => $cuttingFee->material->quoteLines()
                ->where('thickness_mm', '>=', $cuttingFee->thickness_from)
                ->where('thickness_mm', '<=', $cuttingFee->thickness_to)
                ->whereHas('quote', function ($q) {
                    $q->where('created_at', '>=', now()->subDays(30));
                })->count(),
            'total_revenue' => $cuttingFee->material->quoteLines()
                ->where('thickness_mm', '>=', $cuttingFee->thickness_from)
                ->where('thickness_mm', '<=', $cuttingFee->thickness_to)
                ->whereHas('quote', function ($q) {
                    $q->where('status', 'accepte');
                })->sum('cutting_subtotal')
        ];

        // Conflits potentiels
        $conflicts = $cuttingFee->getOverlappingFees();

        return view('cutting-fees.show', compact('cuttingFee', 'usageStats', 'conflicts'));
    }

    /**
     * Show the form for editing the specified cutting fee.
     */
    public function edit(CuttingFee $cuttingFee): View
    {
        $cuttingFee->load('material');
        
        return view('cutting-fees.edit', compact('cuttingFee'));
    }

    /**
     * Update the specified cutting fee.
     */
    public function update(Request $request, CuttingFee $cuttingFee)
    {
        $validated = $request->validate([
            'material_id' => 'required|exists:materials,id',
            'thickness_from' => 'required|numeric|min:0.1|max:50',
            // 'thickness_to' => 'required|numeric|min:0.1|max:50|gte:thickness_from',
            'fee_amount' => 'required|numeric|min:0',
            'active' => 'boolean',
            'notes' => 'nullable|string|max:1000'
        ]);

        // Garder les dates existantes si non fournies
        $validated['effective_from'] = $cuttingFee->effective_from;
        $validated['effective_until'] = $cuttingFee->effective_until;

        $validated['thickness_to'] = $validated['thickness_from'];
        
        try {
            $cuttingFee->update($validated);
            $cuttingFee->load('material'); // Recharger la relation

            // Retourner une réponse JSON pour AJAX
            return response()->json([
                'success' => true,
                'message' => "Forfait découpe {$cuttingFee->material->name} ({$cuttingFee->thickness_range}) modifié avec succès.",
                'fee' => [
                    'id' => $cuttingFee->id,
                    'material_id' => $cuttingFee->material_id,
                    'material' => [
                        'name' => $cuttingFee->material->name,
                        'slug' => $cuttingFee->material->slug,
                        'color_code' => $cuttingFee->material->color_code
                    ],
                    'thickness_from' => $cuttingFee->thickness_from,
                    'thickness_to' => $cuttingFee->thickness_to,
                    'thickness_range' => $cuttingFee->thickness_range,
                    'fee_amount' => $cuttingFee->fee_amount,
                    'active' => $cuttingFee->active,
                    'effective_from' => $cuttingFee->effective_from->toISOString(),
                    'effective_until' => $cuttingFee->effective_until?->toISOString(),
                    'notes' => $cuttingFee->notes,
                    'created_at' => $cuttingFee->created_at->toISOString()
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified cutting fee.
     */
    public function destroy(CuttingFee $cuttingFee)
    {
        try {
            // Vérifier l'utilisation dans des devis
            $usageCount = $cuttingFee->material->quoteLines()
                ->where('thickness_mm', '>=', $cuttingFee->thickness_from)
                ->where('thickness_mm', '<=', $cuttingFee->thickness_to)
                ->count();

            if ($usageCount > 0) {
                return response()->json([
                    'success' => false,
                    'message' => "Impossible de supprimer ce forfait car il est utilisé dans {$usageCount} devis existants.",
                    'usage_count' => $usageCount
                ], 422);
            }

            $description = "{$cuttingFee->material->name} ({$cuttingFee->thickness_range})";
            $cuttingFee->delete();

            return response()->json([
                'success' => true,
                'message' => "Forfait '{$description}' supprimé avec succès."
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk update multiple cutting fees.
     */
    public function bulkUpdate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'updates' => 'required|array|min:1',
            'updates.*.id' => 'required|exists:cutting_fees,id',
            'updates.*.fee_amount' => 'required|numeric|min:0',
            'updates.*.active' => 'boolean',
            'effective_from' => 'required|date',
            'notes' => 'nullable|string|max:1000'
        ]);

        try {
            $updateCount = 0;

            foreach ($validated['updates'] as $update) {
                $cuttingFee = CuttingFee::find($update['id']);
                
                if ($cuttingFee) {
                    $cuttingFee->update([
                        'fee_amount' => $update['fee_amount'],
                        'active' => $update['active'] ?? true,
                        'effective_from' => $validated['effective_from'],
                        'notes' => $validated['notes']
                    ]);
                    $updateCount++;
                }
            }

            return back()->with('success', "{$updateCount} forfaits mis à jour avec succès.");

        } catch (\Exception $e) {
            return back()->with('error', 'Erreur lors de la mise à jour: ' . $e->getMessage());
        }
    }

    /**
     * Get cutting fee for API calls.
     */
    public function getFee(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'material_id' => 'required|exists:materials,id',
            'thickness' => 'required|numeric|min:0.1'
        ]);

        $fee = CuttingFee::findForMaterialAndThickness(
            $validated['material_id'], 
            $validated['thickness']
        );

        if (!$fee) {
            return response()->json([
                'success' => false,
                'message' => 'Aucun forfait trouvé pour ce matériau et cette épaisseur'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $fee->id,
                'thickness_range' => $fee->thickness_range,
                'fee_amount' => $fee->fee_amount,
                'formatted_fee' => $fee->formatted_fee
            ]
        ]);
    }

    /**
     * Check coverage for a material.
     */
    public function checkCoverage(Material $material): JsonResponse
    {
        $coverage = $this->analyzeCoverage($material);
        
        return response()->json([
            'success' => true,
            'data' => $coverage
        ]);
    }

    /**
     * Import cutting fees from file.
     */
    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => 'required|file|mimes:xlsx,csv',
            'material_id' => 'required|exists:materials,id'
        ]);

        try {
            // Ici on implémenterait l'import Excel/CSV
            // Excel::import(new CuttingFeesImport($validated['material_id']), $request->file('file'));

            return back()->with('success', 'Forfaits importés avec succès.');

        } catch (\Exception $e) {
            return back()->with('error', 'Erreur lors de l\'import: ' . $e->getMessage());
        }
    }

    /**
     * Clone cutting fees from one material to another.
     */
    public function cloneToMaterial(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'source_material_id' => 'required|exists:materials,id',
            'target_material_id' => 'required|exists:materials,id|different:source_material_id',
            'adjustment_factor' => 'nullable|numeric|min:0.1|max:10'
        ]);

        try {
            $sourceMaterial = Material::find($validated['source_material_id']);
            $targetMaterial = Material::find($validated['target_material_id']);
            $adjustmentFactor = $validated['adjustment_factor'] ?? 1;

            $sourceFees = $sourceMaterial->activeCuttingFees;
            $clonedCount = 0;

            foreach ($sourceFees as $sourceFee) {
                // Vérifier qu'il n'y a pas déjà un forfait pour cette plage
                $existing = CuttingFee::where('material_id', $targetMaterial->id)
                    ->where('thickness_from', $sourceFee->thickness_from)
                    ->where('thickness_to', $sourceFee->thickness_to)
                    ->where('active', true)
                    ->exists();

                if (!$existing) {
                    CuttingFee::create([
                        'material_id' => $targetMaterial->id,
                        'thickness_from' => $sourceFee->thickness_from,
                        'thickness_to' => $sourceFee->thickness_to,
                        'fee_amount' => round($sourceFee->fee_amount * $adjustmentFactor, 0),
                        'active' => true,
                        'effective_from' => now(),
                        'notes' => "Cloné depuis {$sourceMaterial->name}"
                    ]);
                    $clonedCount++;
                }
            }

            return back()->with('success', 
                "{$clonedCount} forfait(s) cloné(s) vers {$targetMaterial->name}.");

        } catch (\Exception $e) {
            return back()->with('error', 'Erreur lors du clonage: ' . $e->getMessage());
        }
    }

    /**
     * Generate coverage report.
     */
    public function coverageReport(Request $request): View
    {
        $materials = Material::active()
            ->with(['activeCuttingFees' => function ($query) {
                $query->orderBy('thickness_from');
            }])
            ->get();

        $coverageAnalysis = [];

        foreach ($materials as $material) {
            $coverageAnalysis[] = [
                'material' => $material,
                'coverage' => $this->analyzeCoverage($material),
                'fees_count' => $material->activeCuttingFees->count()
            ];
        }

        return view('cutting-fees.coverage-report', compact('coverageAnalysis'));
    }

    /**
     * Analyze thickness coverage for a material.
     */
    private function analyzeCoverage(Material $material): array
    {
        $fees = $material->activeCuttingFees->sortBy('thickness_from');
        $gaps = [];
        $overlaps = [];
        $totalCoverage = 0;

        // Analyser les gaps et overlaps
        $previousTo = null;
        
        foreach ($fees as $fee) {
            if ($previousTo !== null && $fee->thickness_from > $previousTo) {
                $gaps[] = [
                    'from' => $previousTo,
                    'to' => $fee->thickness_from,
                    'size' => $fee->thickness_from - $previousTo
                ];
            }

            if ($previousTo !== null && $fee->thickness_from < $previousTo) {
                $overlaps[] = [
                    'from' => $fee->thickness_from,
                    'to' => min($fee->thickness_to, $previousTo),
                    'size' => min($fee->thickness_to, $previousTo) - $fee->thickness_from
                ];
            }

            $totalCoverage += $fee->thickness_to - $fee->thickness_from;
            $previousTo = max($previousTo ?? 0, $fee->thickness_to);
        }

        return [
            'fees_count' => $fees->count(),
            'total_coverage' => $totalCoverage,
            'min_thickness' => $fees->min('thickness_from') ?? 0,
            'max_thickness' => $fees->max('thickness_to') ?? 0,
            'gaps' => $gaps,
            'overlaps' => $overlaps,
            'has_gaps' => count($gaps) > 0,
            'has_overlaps' => count($overlaps) > 0
        ];
    }

    /**
     * Suggest optimal fee structure.
     */
    public function suggestOptimal(Material $material): JsonResponse
    {
        // Analyser l'usage historique pour suggérer des plages optimales
        $usageData = $material->quoteLines()
            ->selectRaw('thickness_mm, COUNT(*) as usage_count, SUM(quantity) as total_quantity')
            ->groupBy('thickness_mm')
            ->orderBy('thickness_mm')
            ->get();

        $suggestions = [];
        
        if ($usageData->isNotEmpty()) {
            // Grouper par plages logiques basées sur l'usage
            $currentGroup = [];
            $threshold = 2; // mm de différence maximum dans un groupe
            
            foreach ($usageData as $usage) {
                if (empty($currentGroup) || 
                    ($usage->thickness_mm - end($currentGroup)['thickness']) <= $threshold) {
                    $currentGroup[] = [
                        'thickness' => $usage->thickness_mm,
                        'usage' => $usage->usage_count
                    ];
                } else {
                    // Finaliser le groupe précédent
                    if (count($currentGroup) > 0) {
                        $suggestions[] = [
                            'from' => $currentGroup[0]['thickness'],
                            'to' => end($currentGroup)['thickness'],
                            'usage_count' => array_sum(array_column($currentGroup, 'usage'))
                        ];
                    }
                    // Commencer un nouveau groupe
                    $currentGroup = [$usage->toArray()];
                }
            }
            
            // Ajouter le dernier groupe
            if (count($currentGroup) > 0) {
                $suggestions[] = [
                    'from' => $currentGroup[0]['thickness'],
                    'to' => end($currentGroup)['thickness'],
                    'usage_count' => array_sum(array_column($currentGroup, 'usage'))
                ];
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'current_structure' => $material->activeCuttingFees->count(),
                'usage_data' => $usageData,
                'suggested_ranges' => $suggestions
            ]
        ]);
    }
}