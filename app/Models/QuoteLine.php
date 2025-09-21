<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class QuoteLine extends Model
{
    use HasFactory;

    protected $fillable = [
        'quote_id',
        'material_id',
        'line_type',
        'thickness_mm',
        'quantity',
        'sheet_unit_price',
        'cutting_fee',
        'laser_time_per_sheet',
        'laser_cost_per_second',
        'sheet_subtotal',
        'cutting_subtotal',
        'laser_subtotal',
        'line_total',
        'include_sheet_price',
        'laser_time_confirmed',
        'description',
        'technical_notes',
        'dimensions',
        'sort_order'
    ];

    protected $casts = [
        'thickness_mm' => 'decimal:1',
        'quantity' => 'integer',
        'sheet_unit_price' => 'decimal:2',
        'cutting_fee' => 'decimal:2',
        'laser_time_per_sheet' => 'decimal:2',
        'laser_cost_per_second' => 'decimal:2',
        'sheet_subtotal' => 'decimal:2',
        'cutting_subtotal' => 'decimal:2',
        'laser_subtotal' => 'decimal:2',
        'line_total' => 'decimal:2',
        'include_sheet_price' => 'boolean',
        'laser_time_confirmed' => 'boolean',
        'dimensions' => 'array',
        'sort_order' => 'integer'
    ];

    protected $attributes = [
        'laser_cost_per_second' => 10,
        'include_sheet_price' => true,
        'laser_time_confirmed' => false,
        'sort_order' => 0
    ];

    // =============================================================================
    // RELATIONS
    // =============================================================================

    /**
     * Devis parent
     */
    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    /**
     * Matériau utilisé
     */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    // =============================================================================
    // SCOPES
    // =============================================================================

    /**
     * Scope par type de ligne
     */
    public function scopeByType(Builder $query, string $lineType): Builder
    {
        return $query->where('line_type', $lineType);
    }

    /**
     * Scope pour lignes avec feuilles incluses
     */
    public function scopeWithSheets(Builder $query): Builder
    {
        return $query->where('line_type', 'sheet_and_cutting');
    }

    /**
     * Scope pour lignes découpe seulement
     */
    public function scopeCuttingOnly(Builder $query): Builder
    {
        return $query->where('line_type', 'cutting_only');
    }

    /**
     * Scope pour lignes avec temps laser confirmé
     */
    public function scopeLaserConfirmed(Builder $query): Builder
    {
        return $query->where('laser_time_confirmed', true);
    }

    /**
     * Scope pour ordonner par ordre d'affichage
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    // =============================================================================
    // ACCESSORS & MUTATORS
    // =============================================================================

    /**
     * Type de ligne lisible
     */
    public function getLineTypeLabelAttribute(): string
    {
        return match($this->line_type) {
            'sheet_and_cutting' => 'Feuille + Découpe',
            'cutting_only' => 'Découpe uniquement',
            default => 'Non défini'
        };
    }

    /**
     * Description automatique si vide
     */
    public function getDescriptionAttribute(?string $value): string
    {
        if ($value) return $value;
        
        return "{$this->material->name} {$this->thickness_mm}mm - {$this->quantity} feuille(s) - {$this->line_type_label}";
    }

    /**
     * Total formaté
     */
    public function getFormattedTotalAttribute(): string
    {
        return number_format($this->line_total, 0, ',', ' ') . ' FCFA';
    }

    /**
     * Temps laser total pour cette ligne
     */
    public function getTotalLaserTimeAttribute(): float
    {
        return $this->laser_time_per_sheet * $this->quantity;
    }

    // =============================================================================
    // MÉTHODES MÉTIER PRINCIPALES
    // =============================================================================

    /**
     * Initialise la ligne selon le mode du devis
     */
    public function initializeFromQuote(): void
    {
        $this->line_type = $this->quote->client_provides_sheets 
            ? 'cutting_only' 
            : 'sheet_and_cutting';
            
        $this->include_sheet_price = !$this->quote->client_provides_sheets;
        $this->laser_cost_per_second = $this->quote->laser_cost_per_second;
        
        $this->loadPricingData();
        $this->calculateSubtotals();
    }

    /**
     * Charge les données de tarification
     */
    public function loadPricingData(): void
    {
        // Prix de la feuille
        if ($this->include_sheet_price) {
            $sheetPrice = $this->material->getSheetPrice($this->thickness_mm);
            $this->sheet_unit_price = $sheetPrice?->unit_price ?? 0;
        } else {
            $this->sheet_unit_price = 0;
        }

        // Forfait de découpe
        $cuttingFee = $this->material->getCuttingFee($this->thickness_mm);
        $this->cutting_fee = $cuttingFee?->fee_amount ?? 0;
    }

    /**
     * Calcule tous les sous-totaux
     */
    public function calculateSubtotals(): void
    {
        // Sous-total feuilles
        $this->sheet_subtotal = $this->include_sheet_price 
            ? $this->sheet_unit_price * $this->quantity 
            : 0;

        // Sous-total découpe
        $this->cutting_subtotal = $this->cutting_fee * $this->quantity;

        // Sous-total laser (si temps confirmé)
        $this->laser_subtotal = $this->laser_time_confirmed && $this->laser_time_per_sheet > 0
            ? $this->total_laser_time * $this->laser_cost_per_second
            : 0;

        // Total ligne
        $this->line_total = $this->sheet_subtotal + $this->cutting_subtotal + $this->laser_subtotal;
    }

    /**
     * Met à jour le temps laser pour cette ligne
     */
    public function updateLaserTime(float $laserTimePerSheet): void
    {
        $this->laser_time_per_sheet = $laserTimePerSheet;
        $this->laser_time_confirmed = true;
        $this->calculateSubtotals();
        $this->save();

        // Met à jour le devis parent
        $this->quote->calculateTotals();
        $this->quote->save();
    }

    /**
     * Change le mode de la ligne (avec/sans feuilles)
     */
    public function switchMode(bool $includeSheets): void
    {
        $this->line_type = $includeSheets ? 'sheet_and_cutting' : 'cutting_only';
        $this->include_sheet_price = $includeSheets;
        
        $this->loadPricingData();
        $this->calculateSubtotals();
        $this->save();
    }

    /**
     * Clone cette ligne pour un autre devis
     */
    public function cloneForQuote(Quote $newQuote): self
    {
        $clone = $this->replicate();
        $clone->quote_id = $newQuote->id;
        $clone->laser_time_confirmed = false;
        $clone->laser_time_per_sheet = 0;
        
        // Réadapter au mode du nouveau devis
        $clone->line_type = $newQuote->client_provides_sheets 
            ? 'cutting_only' 
            : 'sheet_and_cutting';
        $clone->include_sheet_price = !$newQuote->client_provides_sheets;
        
        $clone->loadPricingData();
        $clone->calculateSubtotals();
        
        return $clone;
    }

    /**
     * Valide les données de la ligne
     */
    public function validateLineData(): array
    {
        $errors = [];

        if ($this->quantity <= 0) {
            $errors[] = 'La quantité doit être supérieure à 0';
        }

        if ($this->thickness_mm <= 0) {
            $errors[] = 'L\'épaisseur doit être supérieure à 0';
        }

        if (!$this->material) {
            $errors[] = 'Matériau requis';
        }

        if ($this->include_sheet_price && $this->sheet_unit_price <= 0) {
            $errors[] = 'Prix de feuille non configuré pour ce matériau/épaisseur';
        }

        if ($this->cutting_fee <= 0) {
            $errors[] = 'Forfait de découpe non configuré pour ce matériau/épaisseur';
        }

        return $errors;
    }

    /**
     * Résumé de la ligne pour affichage
     */
    public function getSummary(): array
    {
        return [
            'material' => $this->material->name,
            'thickness' => $this->thickness_mm . ' mm',
            'quantity' => $this->quantity,
            'type' => $this->line_type_label,
            'sheet_cost' => $this->sheet_subtotal,
            'cutting_cost' => $this->cutting_subtotal,
            'laser_cost' => $this->laser_subtotal,
            'total' => $this->line_total,
            'has_laser_time' => $this->laser_time_confirmed,
            'total_laser_time' => $this->total_laser_time
        ];
    }

    // =============================================================================
    // BOOT METHODS
    // =============================================================================

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($line) {
            // Auto-définition du sort_order
            if ($line->sort_order === 0) {
                $maxOrder = static::where('quote_id', $line->quote_id)->max('sort_order') ?? 0;
                $line->sort_order = $maxOrder + 1;
            }
        });

        static::saving(function ($line) {
            // Recalcul automatique avant sauvegarde
            $line->calculateSubtotals();
        });

        static::saved(function ($line) {
            // Met à jour les totaux du devis parent
            $line->quote->calculateTotals();
            $line->quote->save();
        });

        static::deleted(function ($line) {
            // Met à jour les totaux du devis parent après suppression
            $line->quote->calculateTotals();
            $line->quote->save();
        });
    }

    // Relation vers le fichier DXF (un seul par ligne)
    public function dxfFile()
    {
        return $this->hasOne(DxfFile::class);
    }

    // Vérifier si la ligne a un fichier DXF
    public function hasDxfFile()
    {
        return $this->dxfFile()->exists();
    }
    
}