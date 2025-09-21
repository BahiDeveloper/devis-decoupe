<?php

namespace App\Http\Controllers;

use App\Models\PreparationFee;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;

class PreparationFeeController extends Controller
{
    /**
     * Affichage de la liste des frais de préparation avec filtres et statistiques
     */
    public function index(Request $request): View
    {
        $query = PreparationFee::ordered();

        // Application des filtres basés sur les paramètres de requête
        if ($request->filled('active')) {
            if ($request->active === 'true') {
                $query->active();
            } elseif ($request->active === 'false') {
                $query->where('active', false);
            }
        }

        // Filtre de recherche par nom ou description
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('display_name', 'like', '%' . $request->search . '%')
                  ->orWhere('description', 'like', '%' . $request->search . '%')
                  ->orWhere('level', 'like', '%' . $request->search . '%');
            });
        }

        // Filtre par niveau de préparation
        if ($request->filled('level')) {
            $query->byLevel($request->level);
        }

        $preparationFees = $query->paginate(15)->withQueryString();

        // Calcul des statistiques pour le dashboard
        $stats = [
            'total_fees' => PreparationFee::count(),
            'active_fees' => PreparationFee::active()->count(),
            'average_fee' => PreparationFee::active()->avg('fee_amount') ?? 0,
            'fee_range' => [
                'min' => PreparationFee::active()->min('fee_amount') ?? 0,
                'max' => PreparationFee::active()->max('fee_amount') ?? 0,
            ],
            // Calcul du nombre total d'utilisations dans les devis
            'usage_count' => PreparationFee::withCount('quotes')->get()->sum('quotes_count'),
            'free_fees_count' => PreparationFee::active()->where('fee_amount', 0)->count()
        ];

        // Récupération des niveaux disponibles pour le filtre
        $levels = PreparationFee::distinct('level')->pluck('level');

        return view('preparation-fees.index', compact('preparationFees', 'stats', 'levels'));
    }

    /**
     * Affichage du formulaire de création d'un nouveau frais de préparation
     */
    public function create(): View
    {
        return view('preparation-fees.create');
    }

    /**
     * Enregistrement d'un nouveau frais de préparation
     * Retourne une réponse JSON pour compatibilité AJAX
     */
    // public function store(Request $request)
    // {
    //     $validated = $request->validate([
    //         'level' => 'required|string|max:50',
    //         'display_name' => 'required|string|max:255',
    //         'description' => 'nullable|string|max:1000',
    //         'fee_amount' => 'required|numeric|min:0',
    //         'active' => 'boolean',
    //         'sort_order' => 'nullable|integer|min:0',
    //         'effective_from' => 'required|date',
    //         'effective_until' => 'nullable|date|after:effective_from'
    //     ]);

    //     try {
    //         // Définir un ordre de tri par défaut si non fourni
    //         if (!isset($validated['sort_order'])) {
    //             $validated['sort_order'] = PreparationFee::max('sort_order') + 1;
    //         }

    //         $preparationFee = PreparationFee::create($validated);
            
    //         // Retour JSON pour les requêtes AJAX
    //         return response()->json([
    //             'success' => true,
    //             'message' => "Frais de préparation '{$preparationFee->display_name}' créé avec succès.",
    //             'fee' => [
    //                 'id' => $preparationFee->id,
    //                 'level' => $preparationFee->level,
    //                 'level_label' => $preparationFee->level_label,
    //                 'display_name' => $preparationFee->display_name,
    //                 'description' => $preparationFee->description,
    //                 'fee_amount' => $preparationFee->fee_amount,
    //                 'formatted_amount' => $preparationFee->formatted_amount,
    //                 'active' => $preparationFee->active,
    //                 'sort_order' => $preparationFee->sort_order,
    //                 'effective_from' => $preparationFee->effective_from->toISOString(),
    //                 'effective_until' => $preparationFee->effective_until?->toISOString(),
    //                 'is_free' => $preparationFee->is_free,
    //                 'created_at' => $preparationFee->created_at->toISOString()
    //             ]
    //         ]);

    //     } catch (\Exception $e) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Erreur lors de la création: ' . $e->getMessage()
    //         ], 500);
    //     }
    // }
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'level' => 'required|string|max:50',
                'description' => 'required|string|max:1000',
                'fee_amount' => 'required|numeric|min:0',
                'active' => 'boolean',
                'effective_from' => 'required|date',
                'effective_until' => 'nullable|date|after:effective_from'
            ]);
            
            $preparationFee = PreparationFee::create($validated);
                        
            // Retour JSON pour les requêtes AJAX
            return response()->json([
                'success' => true,
                'message' => "Frais de préparation '{$preparationFee->level}' créé avec succès.",
                'fee' => [
                    'id' => $preparationFee->id,
                    'level' => $preparationFee->level,
                    'description' => $preparationFee->description,
                    'fee_amount' => $preparationFee->fee_amount,
                    'active' => $preparationFee->active,
                    'effective_from' => $preparationFee->effective_from->toISOString(),
                    'effective_until' => $preparationFee->effective_until?->toISOString(),
                    'created_at' => $preparationFee->created_at->toISOString()
                ]
            ]);
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreurs de validation détectées.',
                'errors' => $e->errors()
            ], 422);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Affichage détaillé d'un frais de préparation avec statistiques d'usage
     */
    public function show(PreparationFee $preparationFee): View
    {
        // Récupération des statistiques d'utilisation
        $usageStats = $preparationFee->getUsageStats();

        // Ajout de statistiques supplémentaires
        $additionalStats = [
            'quotes_this_month' => $preparationFee->quotes()
                ->where('created_at', '>=', now()->startOfMonth())
                ->count(),
            'quotes_last_month' => $preparationFee->quotes()
                ->whereBetween('created_at', [
                    now()->subMonth()->startOfMonth(),
                    now()->subMonth()->endOfMonth()
                ])->count(),
            'average_monthly_usage' => $preparationFee->quotes()
                ->where('created_at', '>=', now()->subMonths(6))
                ->count() / 6
        ];

        // Fusion des statistiques
        $usageStats = array_merge($usageStats, $additionalStats);

        return view('preparation-fees.show', compact('preparationFee', 'usageStats'));
    }

    /**
     * Affichage du formulaire d'édition
     */
    public function edit(PreparationFee $preparationFee): View
    {
        return view('preparation-fees.edit', compact('preparationFee'));
    }

    /**
     * Mise à jour d'un frais de préparation existant
     * Retourne une réponse JSON pour compatibilité AJAX
     */
    public function update(Request $request, PreparationFee $preparationFee)
    {
        $validated = $request->validate([
            'level' => 'required|string|max:50',
            // 'display_name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'fee_amount' => 'required|numeric|min:0',
            // 'active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0'
        ]);

        try {
            // Conservation des dates existantes si non modifiées
            $validated['effective_from'] = $preparationFee->effective_from;
            $validated['effective_until'] = $preparationFee->effective_until;

            $preparationFee->update($validated);

            // Retour JSON pour les requêtes AJAX
            return response()->json([
                'success' => true,
                'message' => "Frais de préparation '{$preparationFee->level}' modifié avec succès.",
                'fee' => [
                    'id' => $preparationFee->id,
                    'level' => $preparationFee->level,
                    'level_label' => $preparationFee->level_label,
                    'display_name' => $preparationFee->display_name,
                    'description' => $preparationFee->description,
                    'fee_amount' => $preparationFee->fee_amount,
                    'formatted_amount' => $preparationFee->formatted_amount,
                    'active' => $preparationFee->active,
                    'sort_order' => $preparationFee->sort_order,
                    'effective_from' => $preparationFee->effective_from->toISOString(),
                    'effective_until' => $preparationFee->effective_until?->toISOString(),
                    'is_free' => $preparationFee->is_free,
                    'updated_at' => $preparationFee->updated_at->toISOString()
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
     * Suppression d'un frais de préparation
     * Vérifie l'utilisation avant suppression
     */
    public function destroy(PreparationFee $preparationFee)
    {
        try {
            // Vérification de l'utilisation dans des devis existants
            $usageCount = $preparationFee->quotes()->count();

            if ($usageCount > 0) {
                return response()->json([
                    'success' => false,
                    'message' => "Impossible de supprimer ce frais car il est utilisé dans {$usageCount} devis.",
                    'usage_count' => $usageCount
                ], 422);
            }

            $displayName = $preparationFee->display_name;
            $preparationFee->delete();

            return response()->json([
                'success' => true,
                'message' => "Frais de préparation '{$displayName}' supprimé avec succès."
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Mise à jour en lot de plusieurs frais de préparation
     * Utile pour ajuster plusieurs tarifs simultanément
     */
    public function bulkUpdate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'updates' => 'required|array|min:1',
            'updates.*.id' => 'required|exists:preparation_fees,id',
            'updates.*.fee_amount' => 'required|numeric|min:0',
            'updates.*.active' => 'boolean',
            'effective_from' => 'required|date',
            'notes' => 'nullable|string|max:1000'
        ]);

        try {
            $updateCount = 0;

            foreach ($validated['updates'] as $update) {
                $preparationFee = PreparationFee::find($update['id']);
                
                if ($preparationFee) {
                    $preparationFee->update([
                        'fee_amount' => $update['fee_amount'],
                        'active' => $update['active'] ?? true,
                        'effective_from' => $validated['effective_from'],
                        'description' => $preparationFee->description . 
                                       ($validated['notes'] ? ' - ' . $validated['notes'] : '')
                    ]);
                    $updateCount++;
                }
            }

            return back()->with('success', "{$updateCount} frais de préparation mis à jour avec succès.");

        } catch (\Exception $e) {
            return back()->with('error', 'Erreur lors de la mise à jour: ' . $e->getMessage());
        }
    }

    /**
     * API pour obtenir un frais de préparation par niveau
     * Utilisé dans les devis pour sélection dynamique
     */
    public function getFeeByLevel(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'level' => 'required|string'
        ]);

        $fee = PreparationFee::findByLevel($validated['level']);

        if (!$fee) {
            return response()->json([
                'success' => false,
                'message' => 'Aucun frais trouvé pour ce niveau de préparation'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $fee->id,
                'level' => $fee->level,
                'level_label' => $fee->level_label,
                'display_name' => $fee->display_name,
                'fee_amount' => $fee->fee_amount,
                'formatted_amount' => $fee->formatted_amount,
                'is_free' => $fee->is_free
            ]
        ]);
    }

    /**
     * API pour obtenir toutes les options disponibles
     * Utilisé dans les formulaires de sélection
     */
    public function getAvailableOptions(): JsonResponse
    {
        $options = PreparationFee::getAvailableOptions();

        return response()->json([
            'success' => true,
            'data' => $options->map(function ($fee) {
                return [
                    'id' => $fee->id,
                    'level' => $fee->level,
                    'level_label' => $fee->level_label,
                    'display_name' => $fee->display_name,
                    'short_description' => $fee->short_description,
                    'fee_amount' => $fee->fee_amount,
                    'formatted_amount' => $fee->formatted_amount,
                    'is_free' => $fee->is_free,
                    'sort_order' => $fee->sort_order
                ];
            })
        ]);
    }

    /**
     * Duplication d'un frais existant avec nouvelles dates d'effet
     * Utile pour créer de nouveaux tarifs basés sur l'existant
     */
    public function duplicate(Request $request, PreparationFee $preparationFee): RedirectResponse
    {
        $validated = $request->validate([
            'effective_from' => 'required|date|after:today',
            'fee_amount' => 'nullable|numeric|min:0',
            'adjustment_factor' => 'nullable|numeric|min:0.1|max:10'
        ]);

        try {
            // Calcul du nouveau montant si facteur d'ajustement fourni
            $newAmount = $validated['fee_amount'] ?? null;
            if (isset($validated['adjustment_factor']) && !$newAmount) {
                $newAmount = round($preparationFee->fee_amount * $validated['adjustment_factor'], 0);
            }

            // Désactiver l'ancien frais à la date d'effet du nouveau
            $preparationFee->update([
                'effective_until' => Carbon::parse($validated['effective_from'])->subDay()
            ]);

            // Créer le nouveau frais
            $newFee = $preparationFee->cloneForNewPeriod(
                Carbon::parse($validated['effective_from']),
                $newAmount
            );
            $newFee->save();

            return back()->with('success', 
                "Nouveau frais '{$newFee->display_name}' créé à partir du {$validated['effective_from']}.");

        } catch (\Exception $e) {
            return back()->with('error', 'Erreur lors de la duplication: ' . $e->getMessage());
        }
    }

    /**
     * Réorganisation de l'ordre d'affichage des frais
     * Utilisé pour l'interface de drag & drop
     */
    public function reorder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'items' => 'required|array',
            'items.*.id' => 'required|exists:preparation_fees,id',
            'items.*.sort_order' => 'required|integer|min:0'
        ]);

        try {
            foreach ($validated['items'] as $item) {
                PreparationFee::where('id', $item['id'])
                             ->update(['sort_order' => $item['sort_order']]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Ordre des frais mis à jour avec succès.'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la réorganisation: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Rapport d'utilisation détaillé des frais de préparation
     * Analyse les tendances d'usage sur différentes périodes
     */
    public function usageReport(Request $request): View
    {
        $period = $request->get('period', '12'); // mois par défaut
        $startDate = now()->subMonths((int)$period);

        $preparationFees = PreparationFee::withCount([
            'quotes as total_quotes',
            'quotes as period_quotes' => function ($query) use ($startDate) {
                $query->where('created_at', '>=', $startDate);
            }
        ])->get();

        // Analyse de l'évolution mensuelle
        $monthlyUsage = [];
        for ($i = (int)$period; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $monthKey = $month->format('Y-m');
            
            $monthlyUsage[$monthKey] = [
                'month' => $month->format('M Y'),
                'fees' => []
            ];

            foreach ($preparationFees as $fee) {
                $count = $fee->quotes()
                            ->whereYear('created_at', $month->year)
                            ->whereMonth('created_at', $month->month)
                            ->count();
                            
                $monthlyUsage[$monthKey]['fees'][$fee->id] = [
                    'name' => $fee->display_name,
                    'count' => $count,
                    'revenue' => $count * $fee->fee_amount
                ];
            }
        }

        // Calcul des totaux et moyennes
        $analytics = [
            'total_revenue' => $preparationFees->sum(function ($fee) use ($startDate) {
                return $fee->quotes()->where('created_at', '>=', $startDate)->count() * $fee->fee_amount;
            }),
            'most_used' => $preparationFees->sortByDesc('period_quotes_count')->first(),
            'least_used' => $preparationFees->sortBy('period_quotes_count')->first(),
            'average_fee' => $preparationFees->where('active', true)->avg('fee_amount')
        ];

        return view('preparation-fees.usage-report', compact(
            'preparationFees', 'monthlyUsage', 'analytics', 'period'
        ));
    }

    /**
     * Initialisation des frais de préparation par défaut
     * Méthode d'administration pour setup initial
     */
    public function initializeDefaults(): RedirectResponse
    {
        try {
            PreparationFee::createDefaults();
            
            return back()->with('success', 'Frais de préparation par défaut initialisés avec succès.');
            
        } catch (\Exception $e) {
            return back()->with('error', 'Erreur lors de l\'initialisation: ' . $e->getMessage());
        }
    }


    //Suppression multiple
    public function bulkDelete(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:preparation_fees,id'
        ]);

        try {
            $deletedCount = PreparationFee::whereIn('id', $request->ids)->delete();
            
            return response()->json([
                'success' => true,
                'message' => "{$deletedCount} frais supprimés avec succès."
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression: ' . $e->getMessage()
            ], 500);
        }
    }
}