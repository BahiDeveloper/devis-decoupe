<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Resource API pour formater les données des matériaux en JSON
 * 
 * Transforme les données du modèle Material en format standardisé pour les API
 * Gère les relations, calculs et données conditionnelles
 * 
 * Fichier : app/Http/Resources/MaterialResource.php
 * 
 * Usage :
 * - API endpoints AJAX
 * - Exports JSON
 * - Intégrations tierces
 */
class MaterialResource extends JsonResource
{
    /**
     * Transforme la ressource en tableau JSON
     * 
     * @param \Illuminate\Http\Request $request Requête HTTP courante
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            // =============================================================================
            // DONNÉES DE BASE DU MATÉRIAU
            // =============================================================================
            
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'color_code' => $this->color_code,
            'active' => $this->active,
            'sort_order' => $this->sort_order,

            // =============================================================================
            // MÉTADONNÉES ET CALCULS
            // =============================================================================

            // Indicateurs d'état
            'status' => [
                'is_active' => $this->active,
                'has_pricing' => $this->hasPricing(),
                'can_be_used' => $this->active && $this->hasPricing(),
                'status_label' => $this->active ? 'Actif' : 'Inactif',
                'status_color' => $this->active ? 'success' : 'secondary'
            ],

            // Métadonnées pour l'interface
            'meta' => [
                'display_name' => $this->name,
                'color_code' => $this->color_code,
                'background_style' => "background-color: {$this->color_code}15; border-left: 3px solid {$this->color_code}",
                'badge_style' => "background-color: {$this->color_code}; color: white",
                'created_at_human' => $this->created_at?->diffForHumans(),
                'updated_at_human' => $this->updated_at?->diffForHumans(),
            ],

            // =============================================================================
            // DONNÉES CONDITIONNELLES (selon paramètres de requête)
            // =============================================================================

            // Compteurs de relations (si demandés)
            'counts' => $this->when($request->get('include_counts'), [
                'sheet_prices' => $this->whenCounted('sheetPrices'),
                'cutting_fees' => $this->whenCounted('cuttingFees'),
                'quote_lines' => $this->whenCounted('quoteLines'),
                'active_sheet_prices' => $this->activeSheetPrices->count() ?? 0,
                'active_cutting_fees' => $this->activeCuttingFees->count() ?? 0,
            ]),

            // Épaisseurs disponibles (si demandées)
            'available_thicknesses' => $this->when(
                $request->get('include_thicknesses'),
                fn() => $this->getAvailableThicknesses()
            ),

            // =============================================================================
            // RELATIONS CHARGÉES (si incluses)
            // =============================================================================

            // Prix des feuilles (relation complète)
            'sheet_prices' => $this->when(
                $request->get('include_sheet_prices') || $this->relationLoaded('sheetPrices'),
                function () {
                    return $this->sheetPrices->map(function ($price) {
                        return [
                            'id' => $price->id,
                            'thickness_mm' => $price->thickness_mm,
                            'unit_price' => $price->unit_price,
                            'active' => $price->active,
                            'formatted_price' => number_format($price->unit_price, 0, ',', ' ') . ' FCFA',
                            'created_at' => $price->created_at?->toISOString(),
                            'updated_at' => $price->updated_at?->toISOString(),
                        ];
                    });
                }
            ),

            // Prix des feuilles actifs uniquement (version simplifiée)
            'active_sheet_prices' => $this->when(
                $request->get('include_active_prices'),
                function () {
                    return $this->activeSheetPrices->map(function ($price) {
                        return [
                            'thickness_mm' => $price->thickness_mm,
                            'unit_price' => $price->unit_price,
                            'formatted_price' => number_format($price->unit_price, 0, ',', ' ') . ' FCFA'
                        ];
                    });
                }
            ),

            // Forfaits de découpe (relation complète)
            'cutting_fees' => $this->when(
                $request->get('include_cutting_fees') || $this->relationLoaded('cuttingFees'),
                function () {
                    return $this->cuttingFees->map(function ($fee) {
                        return [
                            'id' => $fee->id,
                            'thickness_from' => $fee->thickness_from,
                            'thickness_to' => $fee->thickness_to,
                            'fee_amount' => $fee->fee_amount,
                            'active' => $fee->active,
                            'thickness_range' => "{$fee->thickness_from}mm - {$fee->thickness_to}mm",
                            'formatted_fee' => number_format($fee->fee_amount, 0, ',', ' ') . ' FCFA',
                            'created_at' => $fee->created_at?->toISOString(),
                            'updated_at' => $fee->updated_at?->toISOString(),
                        ];
                    });
                }
            ),

            // Forfaits de découpe actifs uniquement
            'active_cutting_fees' => $this->when(
                $request->get('include_active_fees'),
                function () {
                    return $this->activeCuttingFees->map(function ($fee) {
                        return [
                            'thickness_from' => $fee->thickness_from,
                            'thickness_to' => $fee->thickness_to,
                            'fee_amount' => $fee->fee_amount,
                            'thickness_range' => "{$fee->thickness_from}mm - {$fee->thickness_to}mm",
                            'formatted_fee' => number_format($fee->fee_amount, 0, ',', ' ') . ' FCFA'
                        ];
                    });
                }
            ),

            // =============================================================================
            // STATISTIQUES D'USAGE (si demandées)
            // =============================================================================

            'usage_stats' => $this->when($request->get('include_stats'), function () {
                return [
                    'total_quotes' => $this->quoteLines()->count(),
                    'recent_quotes' => $this->quoteLines()
                        ->whereHas('quote', function ($q) {
                            $q->where('created_at', '>=', now()->subDays(30));
                        })->count(),
                    'total_revenue' => $this->quoteLines()
                        ->whereHas('quote', function ($q) {
                            $q->where('status', 'accepte');
                        })->sum('line_total'),
                    'average_thickness' => $this->quoteLines()
                        ->avg('thickness_mm'),
                    'most_used_thickness' => $this->quoteLines()
                        ->select('thickness_mm')
                        ->groupBy('thickness_mm')
                        ->orderByRaw('COUNT(*) DESC')
                        ->value('thickness_mm'),
                ];
            }),

            // =============================================================================
            // DONNÉES POUR FORMULAIRES (si demandées)
            // =============================================================================

            // Données optimisées pour sélecteurs/formulaires
            'form_data' => $this->when($request->get('for_forms'), [
                'value' => $this->id,
                'label' => $this->name,
                'color' => $this->color_code,
                'disabled' => !$this->active,
                'has_pricing' => $this->hasPricing(),
                'available_thicknesses' => $this->getAvailableThicknesses(),
            ]),

            // =============================================================================
            // DONNÉES DE CALCUL (pour API de devis)
            // =============================================================================

            // Données de tarification rapide (pour calculateurs de devis)
            'pricing_data' => $this->when($request->get('for_pricing'), function () {
                $data = [
                    'material_id' => $this->id,
                    'material_name' => $this->name,
                    'has_complete_pricing' => $this->hasPricing(),
                    'sheet_prices_by_thickness' => [],
                    'cutting_fees_by_range' => [],
                ];

                // Prix des feuilles indexés par épaisseur
                foreach ($this->activeSheetPrices as $price) {
                    $data['sheet_prices_by_thickness'][$price->thickness_mm] = [
                        'unit_price' => $price->unit_price,
                        'formatted' => number_format($price->unit_price, 0, ',', ' ') . ' FCFA'
                    ];
                }

                // Forfaits de découpe indexés par gamme
                foreach ($this->activeCuttingFees as $fee) {
                    $data['cutting_fees_by_range']["{$fee->thickness_from}-{$fee->thickness_to}"] = [
                        'thickness_from' => $fee->thickness_from,
                        'thickness_to' => $fee->thickness_to,
                        'fee_amount' => $fee->fee_amount,
                        'formatted' => number_format($fee->fee_amount, 0, ',', ' ') . ' FCFA'
                    ];
                }

                return $data;
            }),

            // =============================================================================
            // TIMESTAMPS
            // =============================================================================

            'timestamps' => [
                'created_at' => $this->created_at?->toISOString(),
                'updated_at' => $this->updated_at?->toISOString(),
                'created_at_formatted' => $this->created_at?->format('d/m/Y H:i'),
                'updated_at_formatted' => $this->updated_at?->format('d/m/Y H:i'),
            ],

            // =============================================================================
            // LIENS ET ACTIONS (si autorisés)
            // =============================================================================

            'links' => $this->when($request->get('include_links'), [
                'self' => route('materials.show', $this->id),
                'edit' => route('materials.edit', $this->id),
                'sheet_prices' => route('sheet-prices.by-material', $this->id),
                'cutting_fees' => route('cutting-fees.by-material', $this->id),
            ]),

            // Actions disponibles selon les permissions
            'permissions' => $this->when($request->user(), function () use ($request) {
                $user = $request->user();
                return [
                    'can_view' => $user->can('view', $this->resource),
                    'can_update' => $user->can('update', $this->resource),
                    'can_delete' => $user->can('delete', $this->resource),
                    'can_toggle_status' => $user->can('toggleStatus', $this->resource),
                    'can_manage_pricing' => $user->can('managePricing', $this->resource),
                ];
            }),
        ];
    }

    /**
     * Données supplémentaires à inclure dans la réponse
     * 
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function with(Request $request): array
    {
        return [
            'meta' => [
                'version' => '1.0',
                'generated_at' => now()->toISOString(),
                'includes' => array_filter([
                    'counts' => $request->get('include_counts'),
                    'thicknesses' => $request->get('include_thicknesses'),
                    'sheet_prices' => $request->get('include_sheet_prices'),
                    'cutting_fees' => $request->get('include_cutting_fees'),
                    'stats' => $request->get('include_stats'),
                    'active_prices' => $request->get('include_active_prices'),
                    'active_fees' => $request->get('include_active_fees'),
                    'links' => $request->get('include_links'),
                    'pricing_data' => $request->get('for_pricing'),
                    'form_data' => $request->get('for_forms'),
                ])
            ]
        ];
    }
}