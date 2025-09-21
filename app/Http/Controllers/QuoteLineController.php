<?php

namespace App\Http\Controllers;

use App\Models\Quote;
use App\Models\QuoteLine;
use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;

class QuoteLineController extends Controller
{
    /**
     * Display a listing of quote lines for a specific quote.
     */
    public function index(Quote $quote): View
    {
        $quote->load(['lines.material', 'client']);
        
        return view('quote-lines.index', compact('quote'));
    }

    /**
     * Show the form for creating a new quote line.
     */
    public function create(Quote $quote): View
    {
        if (!$quote->is_editable) {
            return redirect()
                ->route('quotes.show', $quote)
                ->with('error', 'Ce devis ne peut plus être modifié.');
        }

        $materials = Material::active()->ordered()->get();
        
        return view('quote-lines.create', compact('quote', 'materials'));
    }

    /**
     * Store a newly created quote line.
     */
    public function store(Request $request, Quote $quote): RedirectResponse
    {
        if (!$quote->is_editable) {
            return back()->with('error', 'Ce devis ne peut plus être modifié.');
        }

        $validated = $request->validate([
            'material_id' => 'required|exists:materials,id',
            'thickness_mm' => 'required|numeric|min:0.1|max:50',
            'quantity' => 'required|integer|min:1|max:1000',
            'description' => 'nullable|string|max:500',
            'technical_notes' => 'nullable|string|max:1000',
            'dimensions' => 'nullable|array'
        ]);

        try {
            // Créer la ligne
            $line = $quote->lines()->create($validated);

            // Initialiser selon le mode du devis
            $line->initializeFromQuote();
            $line->save();

            // Recalculer les totaux du devis
            $quote->calculateTotals();
            $quote->save();

            // Log de l'action
            $quote->logHistory('line_added', [
                'line_id' => $line->id,
                'material' => $line->material->name,
                'quantity' => $line->quantity
            ]);

            return redirect()
                ->route('quotes.show', $quote)
                ->with('success', 'Ligne ajoutée avec succès.');

        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Erreur lors de la création de la ligne: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified quote line.
     */
    public function show(QuoteLine $quoteLine): JsonResponse
    {
        $quoteLine->load('material');
        
        return response()->json([
            'line' => $quoteLine,
            'summary' => $quoteLine->getSummary(),
            'validation_errors' => $quoteLine->validateLineData()
        ]);
    }

    /**
     * Show the form for editing the specified quote line.
     */
    public function edit(QuoteLine $quoteLine): View
    {
        if (!$quoteLine->quote->is_editable) {
            return redirect()
                ->route('quotes.show', $quoteLine->quote)
                ->with('error', 'Ce devis ne peut plus être modifié.');
        }

        $quoteLine->load('material');
        $materials = Material::active()->ordered()->get();
        
        return view('quote-lines.edit', compact('quoteLine', 'materials'));
    }

    /**
     * Update the specified quote line.
     */
    public function update(Request $request, QuoteLine $quoteLine): RedirectResponse
    {
        if (!$quoteLine->quote->is_editable) {
            return back()->with('error', 'Ce devis ne peut plus être modifié.');
        }

        $validated = $request->validate([
            'material_id' => 'required|exists:materials,id',
            'thickness_mm' => 'required|numeric|min:0.1|max:50',
            'quantity' => 'required|integer|min:1|max:1000',
            'description' => 'nullable|string|max:500',
            'technical_notes' => 'nullable|string|max:1000',
            'dimensions' => 'nullable|array'
        ]);

        try {
            $oldValues = $quoteLine->toArray();
            
            $quoteLine->update($validated);
            
            // Recharger les données de tarification si le matériau ou l'épaisseur a changé
            if ($quoteLine->wasChanged(['material_id', 'thickness_mm'])) {
                $quoteLine->loadPricingData();
            }
            
            $quoteLine->calculateSubtotals();
            $quoteLine->save();

            // Recalculer les totaux du devis
            $quoteLine->quote->calculateTotals();
            $quoteLine->quote->save();

            // Log de l'action
            $quoteLine->quote->logHistory('line_updated', $oldValues, $quoteLine->toArray());

            return redirect()
                ->route('quotes.show', $quoteLine->quote)
                ->with('success', 'Ligne mise à jour avec succès.');

        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Erreur lors de la mise à jour: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified quote line.
     */
    public function destroy(QuoteLine $quoteLine): RedirectResponse
    {
        if (!$quoteLine->quote->is_editable) {
            return back()->with('error', 'Ce devis ne peut plus être modifié.');
        }

        try {
            $quote = $quoteLine->quote;
            $description = $quoteLine->description;
            
            $quoteLine->delete();

            // Les totaux sont recalculés automatiquement via le boot method
            
            // Log de l'action
            $quote->logHistory('line_removed', [
                'description' => $description,
                'line_total' => $quoteLine->line_total
            ]);

            return redirect()
                ->route('quotes.show', $quote)
                ->with('success', 'Ligne supprimée avec succès.');

        } catch (\Exception $e) {
            return back()
                ->with('error', 'Erreur lors de la suppression: ' . $e->getMessage());
        }
    }

    /**
     * Switch line mode between client/DYM sheets.
     */
    public function switchMode(QuoteLine $quoteLine): JsonResponse
    {
        if (!$quoteLine->quote->is_editable) {
            return response()->json([
                'success' => false,
                'message' => 'Ce devis ne peut plus être modifié.'
            ], 400);
        }

        try {
            $oldMode = $quoteLine->include_sheet_price;
            $newMode = !$oldMode;
            
            $quoteLine->switchMode($newMode);

            return response()->json([
                'success' => true,
                'include_sheet_price' => $quoteLine->include_sheet_price,
                'line_type' => $quoteLine->line_type,
                'line_type_label' => $quoteLine->line_type_label,
                'sheet_subtotal' => $quoteLine->sheet_subtotal,
                'line_total' => $quoteLine->line_total,
                'formatted_total' => $quoteLine->formatted_total,
                'message' => 'Mode de ligne changé avec succès.'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du changement de mode: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update laser time for a specific line.
     */
    public function updateLaserTime(Request $request, QuoteLine $quoteLine): JsonResponse
    {
        $validated = $request->validate([
            'laser_time_per_sheet' => 'required|numeric|min:0'
        ]);

        try {
            $quoteLine->updateLaserTime($validated['laser_time_per_sheet']);

            return response()->json([
                'success' => true,
                'laser_time_per_sheet' => $quoteLine->laser_time_per_sheet,
                'total_laser_time' => $quoteLine->total_laser_time,
                'laser_subtotal' => $quoteLine->laser_subtotal,
                'line_total' => $quoteLine->line_total,
                'quote_total' => $quoteLine->quote->total_ttc,
                'message' => 'Temps laser mis à jour avec succès.'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reorder quote lines.
     */
    public function reorder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'quote_id' => 'required|exists:quotes,id',
            'lines' => 'required|array|min:1',
            'lines.*.id' => 'required|exists:quote_lines,id',
            'lines.*.sort_order' => 'required|integer|min:1'
        ]);

        try {
            $quote = Quote::findOrFail($validated['quote_id']);
            
            if (!$quote->is_editable) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ce devis ne peut plus être modifié.'
                ], 400);
            }

            foreach ($validated['lines'] as $lineData) {
                QuoteLine::where('id', $lineData['id'])
                    ->where('quote_id', $quote->id)
                    ->update(['sort_order' => $lineData['sort_order']]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Ordre des lignes mis à jour avec succès.'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du réordonnement: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Duplicate a quote line.
     */
    public function duplicate(QuoteLine $quoteLine): JsonResponse
    {
        if (!$quoteLine->quote->is_editable) {
            return response()->json([
                'success' => false,
                'message' => 'Ce devis ne peut plus être modifié.'
            ], 400);
        }

        try {
            $newLine = $quoteLine->replicate();
            $newLine->description = $newLine->description . ' (copie)';
            $newLine->laser_time_confirmed = false;
            $newLine->laser_time_per_sheet = 0;
            $newLine->save();

            // Recalculer
            $newLine->calculateSubtotals();
            $newLine->save();

            $quoteLine->quote->calculateTotals();
            $quoteLine->quote->save();

            return response()->json([
                'success' => true,
                'new_line_id' => $newLine->id,
                'message' => 'Ligne dupliquée avec succès.'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la duplication: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get pricing for material and thickness.
     */
    public function getPricing(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'material_id' => 'required|exists:materials,id',
            'thickness_mm' => 'required|numeric|min:0.1',
            'quantity' => 'required|integer|min:1',
            'include_sheets' => 'boolean'
        ]);

        try {
            $material = Material::findOrFail($validated['material_id']);
            
            $cost = $material->calculateCost(
                $validated['thickness_mm'],
                $validated['quantity'],
                $validated['include_sheets'] ?? true
            );

            return response()->json([
                'success' => true,
                'pricing' => $cost
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du calcul des prix: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk operations on quote lines.
     */
    public function bulkAction(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'action' => 'required|in:delete,duplicate,switch_mode,update_laser_time',
            'line_ids' => 'required|array|min:1',
            'line_ids.*' => 'exists:quote_lines,id',
            'laser_time_per_sheet' => 'nullable|numeric|min:0'
        ]);

        try {
            $lines = QuoteLine::whereIn('id', $validated['line_ids'])
                ->with('quote')
                ->get();

            // Vérifier que toutes les lignes appartiennent à des devis modifiables
            foreach ($lines as $line) {
                if (!$line->quote->is_editable) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Certains devis ne peuvent plus être modifiés.'
                    ], 400);
                }
            }

            $processed = 0;
            $affectedQuotes = collect();

            foreach ($lines as $line) {
                switch ($validated['action']) {
                    case 'delete':
                        $affectedQuotes->push($line->quote);
                        $line->delete();
                        $processed++;
                        break;

                    case 'duplicate':
                        $newLine = $line->replicate();
                        $newLine->description = $newLine->description . ' (copie)';
                        $newLine->laser_time_confirmed = false;
                        $newLine->laser_time_per_sheet = 0;
                        $newLine->save();
                        $affectedQuotes->push($line->quote);
                        $processed++;
                        break;

                    case 'switch_mode':
                        $line->switchMode(!$line->include_sheet_price);
                        $affectedQuotes->push($line->quote);
                        $processed++;
                        break;

                    case 'update_laser_time':
                        if (isset($validated['laser_time_per_sheet'])) {
                            $line->updateLaserTime($validated['laser_time_per_sheet']);
                            $affectedQuotes->push($line->quote);
                            $processed++;
                        }
                        break;
                }
            }

            // Recalculer les totaux des devis affectés
            $affectedQuotes->unique('id')->each(function ($quote) {
                $quote->calculateTotals();
                $quote->save();
            });

            return response()->json([
                'success' => true,
                'processed' => $processed,
                'message' => "{$processed} ligne(s) traitée(s) avec succès."
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'opération: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Quick add line via AJAX.
     */
    public function quickAdd(Request $request, Quote $quote): JsonResponse
    {
        if (!$quote->is_editable) {
            return response()->json([
                'success' => false,
                'message' => 'Ce devis ne peut plus être modifié.'
            ], 400);
        }

        $validated = $request->validate([
            'material_id' => 'required|exists:materials,id',
            'thickness_mm' => 'required|numeric|min:0.1',
            'quantity' => 'required|integer|min:1'
        ]);

        try {
            $line = $quote->lines()->create($validated);
            $line->initializeFromQuote();
            $line->save();

            $quote->calculateTotals();
            $quote->save();

            return response()->json([
                'success' => true,
                'line' => [
                    'id' => $line->id,
                    'material_name' => $line->material->name,
                    'thickness_mm' => $line->thickness_mm,
                    'quantity' => $line->quantity,
                    'line_total' => $line->line_total,
                    'formatted_total' => $line->formatted_total
                ],
                'quote_total' => $quote->total_ttc,
                'message' => 'Ligne ajoutée rapidement.'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get line details for editing modal.
     */
    public function getDetails(QuoteLine $quoteLine): JsonResponse
    {
        $quoteLine->load('material');
        
        return response()->json([
            'line' => $quoteLine,
            'material_pricing' => $quoteLine->material->calculateCost(
                $quoteLine->thickness_mm,
                $quoteLine->quantity,
                $quoteLine->include_sheet_price
            ),
            'validation_errors' => $quoteLine->validateLineData(),
            'is_editable' => $quoteLine->quote->is_editable
        ]);
    }
}