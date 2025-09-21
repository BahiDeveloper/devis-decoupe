<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class SheetPrice extends Model
{
    use HasFactory;

    protected $fillable = [
        'material_id',
        'size_id',
        'thickness_mm',
        'unit_price',
        'active',
        'effective_from',
        'effective_until',
        'notes'
    ];

    protected $casts = [
        'thickness_mm' => 'decimal:1',
        'unit_price' => 'decimal:2',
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
     * Scope pour prix actifs
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    /**
     * Scope pour prix valides à une date donnée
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
     * Scope pour un matériau et épaisseur spécifiques
     */
    public function scopeForMaterialAndThickness(Builder $query, int $materialId, float $thickness): Builder
    {
        return $query->where('material_id', $materialId)
                    ->where('thickness_mm', $thickness);
    }

    /**
     * Scope pour ordonner par épaisseur
     */
    public function scopeOrderedByThickness(Builder $query): Builder
    {
        return $query->orderBy('thickness_mm');
    }

    /**
     * Scope pour recherche globale
     */
    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->whereHas('material', function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%");
        })->orWhere('thickness_mm', 'like', "%{$search}%")
          ->orWhere('unit_price', 'like', "%{$search}%");
    }

    // =============================================================================
    // ACCESSORS & MUTATORS
    // =============================================================================

    /**
     * Prix formaté avec devise
     */
    public function getFormattedPriceAttribute(): string
    {
        return number_format($this->unit_price, 0, ',', ' ') . ' FCFA HT';
    }

    /**
     * Épaisseur formatée
     */
    public function getFormattedThicknessAttribute(): string
    {
        return $this->thickness_mm . ' mm';
    }

    /**
     * Statut de validité
     */
    public function getIsCurrentlyValidAttribute(): bool
    {
        if (!$this->active) return false;
        
        $now = now();
        
        if ($this->effective_from > $now) return false;
        
        if ($this->effective_until && $this->effective_until < $now) return false;
        
        return true;
    }

    /**
     * Description complète
     */
    public function getDescriptionAttribute(): string
    {
        return "{$this->material->name} - {$this->formatted_thickness} - {$this->formatted_price}";
    }

    // =============================================================================
    // MÉTHODES MÉTIER
    // =============================================================================

    /**
     * Vérifie si ce prix est valide pour une date donnée
     */
    public function isValidAt(Carbon $date = null): bool
    {
        $date = $date ?? now();
        
        return $this->active && 
               $this->effective_from <= $date &&
               ($this->effective_until === null || $this->effective_until >= $date);
    }

    /**
     * Calcule le coût total pour une quantité donnée
     */
    public function calculateTotal(int $quantity): float
    {
        return $this->unit_price * $quantity;
    }

    /**
     * Obtient l'historique des prix pour ce matériau/épaisseur
     */
    public function getPriceHistory(): \Illuminate\Database\Eloquent\Collection
    {
        return static::where('material_id', $this->material_id)
                    ->where('thickness_mm', $this->thickness_mm)
                    ->orderBy('effective_from', 'desc')
                    ->get();
    }

    /**
     * Calcule la variation de prix par rapport au prix précédent
     */
    public function getPriceVariation(): array
    {
        $previousPrice = static::where('material_id', $this->material_id)
                             ->where('thickness_mm', $this->thickness_mm)
                             ->where('effective_from', '<', $this->effective_from)
                             ->orderBy('effective_from', 'desc')
                             ->first();

        if (!$previousPrice) {
            return [
                'has_previous' => false,
                'amount_change' => 0,
                'percentage_change' => 0
            ];
        }

        $amountChange = $this->unit_price - $previousPrice->unit_price;
        $percentageChange = $previousPrice->unit_price > 0 
            ? ($amountChange / $previousPrice->unit_price) * 100 
            : 0;

        return [
            'has_previous' => true,
            'previous_price' => $previousPrice->unit_price,
            'amount_change' => $amountChange,
            'percentage_change' => round($percentageChange, 2),
            'is_increase' => $amountChange > 0
        ];
    }

    /**
     * Clone ce prix avec une nouvelle date d'effet
     */
    public function cloneForNewPeriod(Carbon $newEffectiveFrom, ?float $newPrice = null): self
    {
        $clone = $this->replicate();
        $clone->effective_from = $newEffectiveFrom;
        $clone->effective_until = null;
        
        if ($newPrice !== null) {
            $clone->unit_price = $newPrice;
        }
        
        return $clone;
    }

    // =============================================================================
    // BOOT METHODS
    // =============================================================================

    protected static function boot()
    {
        parent::boot();

        // Valider qu'il n'y a pas de chevauchement de dates
        static::saving(function ($sheetPrice) {
            if ($sheetPrice->active) {
                // $conflicting = static::where('material_id', $sheetPrice->material_id)
                //                    ->where('thickness_mm', $sheetPrice->thickness_mm)
                //                    ->where('active', true)
                $conflicting = static::where('material_id', $sheetPrice->material_id)
                   ->where('size_id', $sheetPrice->size_id)
                   ->where('thickness_mm', $sheetPrice->thickness_mm)
                   ->where('active', true)
                                   ->where('id', '!=', $sheetPrice->id ?? 0)
                                   ->where(function ($query) use ($sheetPrice) {
                                       $query->where(function ($q) use ($sheetPrice) {
                                           // Nouveau prix commence pendant une période existante
                                           $q->where('effective_from', '<=', $sheetPrice->effective_from)
                                             ->where(function ($subQ) use ($sheetPrice) {
                                                 $subQ->whereNull('effective_until')
                                                      ->orWhere('effective_until', '>=', $sheetPrice->effective_from);
                                             });
                                       })->orWhere(function ($q) use ($sheetPrice) {
                                           // Période existante commence pendant le nouveau prix
                                           if ($sheetPrice->effective_until) {
                                               $q->where('effective_from', '<=', $sheetPrice->effective_until)
                                                 ->where('effective_from', '>=', $sheetPrice->effective_from);
                                           }
                                       });
                                   })
                                   ->exists();

                if ($conflicting) {
                    throw new \InvalidArgumentException(
                        'Il existe déjà un prix actif pour ce matériau et cette épaisseur sur cette période.'
                    );
                }
            }
        });
    }

    /**
     * Relation avec la taille de plaque
     * Chaque prix appartient à une taille de plaque spécifique
     * 
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function sheetSize(): BelongsTo
    {
        return $this->belongsTo(SheetSize::class, 'size_id');
    }
}