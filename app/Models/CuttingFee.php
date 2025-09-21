<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class CuttingFee extends Model
{
    use HasFactory;

    protected $fillable = [
        'material_id',
        'thickness_from',
        'thickness_to',
        'fee_amount',
        'active',
        'effective_from',
        'effective_until',
        'notes'
    ];

    protected $casts = [
        'thickness_from' => 'decimal:1',
        'thickness_to' => 'decimal:1',
        'fee_amount' => 'decimal:2',
        'active' => 'boolean',
        'effective_from' => 'date',
        'effective_until' => 'date'
    ];

    protected $attributes = [
        'active' => true
    ];

    // =============================================================================
    // RELATIONS
    // =============================================================================

    /**
     * Matériau associé
     */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    // =============================================================================
    // SCOPES
    // =============================================================================

    /**
     * Scope pour forfaits actifs
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    /**
     * Scope pour forfaits valides à une date donnée
     */
    public function scopeValidAt(Builder $query, Carbon $date = null): Builder
    {
        $date = $date ?? now();
        
        return $query->where('effective_from', '<=', $date)
                    ->where(function ($q) use ($date) {
                        $q->whereNull('effective_until')
                          ->orWhere('effective_until', '>=', $date);
                    });
    }

    /**
     * Scope pour une épaisseur donnée
     */
    public function scopeForThickness(Builder $query, float $thickness): Builder
    {
        return $query->where('thickness_from', '<=', $thickness)
                    ->where('thickness_to', '>=', $thickness);
    }

    /**
     * Scope pour un matériau spécifique
     */
    public function scopeForMaterial(Builder $query, int $materialId): Builder
    {
        return $query->where('material_id', $materialId);
    }

    // =============================================================================
    // ACCESSORS & MUTATORS
    // =============================================================================

    /**
     * Plage d'épaisseur formatée
     */
    public function getThicknessRangeAttribute(): string
    {
        if ($this->thickness_from == $this->thickness_to) {
            return $this->thickness_from . ' mm';
        }
        return $this->thickness_from . ' - ' . $this->thickness_to . ' mm';
    }

    /**
     * Forfait formaté
     */
    public function getFormattedFeeAttribute(): string
    {
        return number_format($this->fee_amount, 0, ',', ' ') . ' FCFA HT';
    }

    /**
     * Description complète
     */
    public function getDescriptionAttribute(): string
    {
        return "{$this->material->name} ({$this->thickness_range}) - {$this->formatted_fee}";
    }

    // =============================================================================
    // MÉTHODES MÉTIER
    // =============================================================================

    /**
     * Vérifie si ce forfait est applicable pour une épaisseur
     */
    public function isApplicableFor(float $thickness): bool
    {
        return $this->active && 
               $this->thickness_from <= $thickness && 
               $this->thickness_to >= $thickness &&
               $this->isValidAt();
    }

    /**
     * Vérifie si ce forfait est valide à une date donnée
     */
    public function isValidAt(Carbon $date = null): bool
    {
        $date = $date ?? now();
        
        return $this->effective_from <= $date &&
               ($this->effective_until === null || $this->effective_until >= $date);
    }

    /**
     * Calcule le coût total pour une quantité donnée
     */
    public function calculateTotal(int $quantity): float
    {
        return $this->fee_amount * $quantity;
    }

    /**
     * Obtient les forfaits qui se chevauchent avec celui-ci
     */
    public function getOverlappingFees(): \Illuminate\Database\Eloquent\Collection
    {
        return static::where('material_id', $this->material_id)
                    ->where('active', true)
                    ->where('id', '!=', $this->id ?? 0)
                    ->where(function ($query) {
                        $query->where(function ($q) {
                            // Chevauchement par le début
                            $q->where('thickness_from', '<=', $this->thickness_to)
                              ->where('thickness_to', '>=', $this->thickness_from);
                        });
                    })
                    ->get();
    }

    /**
     * Clone ce forfait pour une nouvelle période
     */
    public function cloneForNewPeriod(Carbon $newEffectiveFrom, ?float $newFeeAmount = null): self
    {
        $clone = $this->replicate();
        $clone->effective_from = $newEffectiveFrom;
        $clone->effective_until = null;
        
        if ($newFeeAmount !== null) {
            $clone->fee_amount = $newFeeAmount;
        }
        
        return $clone;
    }

    // =============================================================================
    // MÉTHODES STATIQUES
    // =============================================================================

    /**
     * Trouve le forfait applicable pour un matériau et une épaisseur
     */
    public static function findForMaterialAndThickness(int $materialId, float $thickness): ?self
    {
        return static::active()
                    ->validAt()
                    ->forMaterial($materialId)
                    ->forThickness($thickness)
                    ->orderBy('thickness_from')
                    ->first();
    }

    /**
     * Obtient tous les forfaits pour un matériau donné
     */
    public static function getForMaterial(int $materialId): \Illuminate\Database\Eloquent\Collection
    {
        return static::active()
                    ->validAt()
                    ->forMaterial($materialId)
                    ->orderBy('thickness_from')
                    ->get();
    }

    // =============================================================================
    // BOOT METHODS
    // =============================================================================

    protected static function boot()
    {
        parent::boot();

        // Validation des plages d'épaisseur
        static::saving(function ($cuttingFee) {
            if ($cuttingFee->thickness_from > $cuttingFee->thickness_to) {
                throw new \InvalidArgumentException(
                    'L\'épaisseur minimale ne peut pas être supérieure à l\'épaisseur maximale.'
                );
            }

            // Vérifier les chevauchements si actif
            if ($cuttingFee->active) {
                $overlapping = $cuttingFee->getOverlappingFees();
                if ($overlapping->isNotEmpty()) {
                    throw new \InvalidArgumentException(
                        'Ce forfait chevauche avec un forfait existant pour le même matériau.'
                    );
                }
            }
        });
    }
}