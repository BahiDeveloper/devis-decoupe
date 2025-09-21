<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class Material extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'color_code',
        'active',
        'sort_order'
    ];

    protected $casts = [
        'active' => 'boolean',
        'sort_order' => 'integer'
    ];

    protected $attributes = [
        'active' => true,
        'sort_order' => 0
    ];

    // =============================================================================
    // RELATIONS
    // =============================================================================

    /**
     * Prix des feuilles pour ce matériau
     */
    public function sheetPrices(): HasMany
    {
        return $this->hasMany(SheetPrice::class)->orderBy('thickness_mm');
    }

    /**
     * Prix des feuilles actifs uniquement
     */
    public function activeSheetPrices(): HasMany
    {
        return $this->sheetPrices()->where('active', true);
    }

    /**
     * Forfaits de découpe pour ce matériau
     */
    public function cuttingFees(): HasMany
    {
        return $this->hasMany(CuttingFee::class)->orderBy('thickness_from');
    }

    /**
     * Forfaits de découpe actifs uniquement
     */
    public function activeCuttingFees(): HasMany
    {
        return $this->cuttingFees()->where('active', true);
    }

    /**
     * Lignes de devis utilisant ce matériau
     */
    public function quoteLines(): HasMany
    {
        return $this->hasMany(QuoteLine::class);
    }

    // =============================================================================
    // SCOPES
    // =============================================================================

    /**
     * Scope pour matériaux actifs uniquement
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    /**
     * Scope pour ordonner par ordre d'affichage
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Scope pour recherche par nom
     */
    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
    }

    // =============================================================================
    // ACCESSORS & MUTATORS
    // =============================================================================

    /**
     * Génère automatiquement le slug lors de la sauvegarde
     */
    public function setNameAttribute(string $value): void
    {
        $this->attributes['name'] = $value;
        
        if (empty($this->attributes['slug'])) {
            $this->attributes['slug'] = Str::slug($value);
        }
    }

    /**
     * Couleur par défaut si non définie
     */
    public function getColorCodeAttribute(?string $value): string
    {
        return $value ?? $this->getDefaultColor();
    }

    // =============================================================================
    // MÉTHODES MÉTIER
    // =============================================================================

    /**
     * Obtient le prix d'une feuille pour une épaisseur donnée
     */
    public function getSheetPrice(float $thickness): ?SheetPrice
    {
        return $this->activeSheetPrices()
                   ->where('thickness_mm', $thickness)
                   ->first();
    }

    /**
     * Obtient le forfait de découpe pour une épaisseur donnée
     */
    public function getCuttingFee(float $thickness): ?CuttingFee
    {
        return $this->activeCuttingFees()
                   ->where('thickness_from', '<=', $thickness)
                   ->where('thickness_to', '>=', $thickness)
                   ->first();
    }

    /**
     * Vérifie si le matériau a des prix configurés
     */
    public function hasPricing(): bool
    {
        return $this->activeSheetPrices()->exists() && 
               $this->activeCuttingFees()->exists();
    }

    /**
     * Obtient toutes les épaisseurs disponibles pour ce matériau
     */
    public function getAvailableThicknesses(): array
    {
        return $this->activeSheetPrices()
                   ->pluck('thickness_mm')
                   ->unique()
                   ->sort()
                   ->values()
                   ->toArray();
    }

    /**
     * Calcule le coût total pour une quantité et épaisseur données
     * 
     * @param float $thickness Épaisseur en mm
     * @param int $quantity Quantité de feuilles
     * @param bool $includeSheets Inclure le prix des feuilles
     * @return array
     */
    public function calculateCost(float $thickness, int $quantity, bool $includeSheets = true): array
    {
        $sheetPrice = $this->getSheetPrice($thickness);
        $cuttingFee = $this->getCuttingFee($thickness);

        $result = [
            'sheet_unit_price' => $sheetPrice?->unit_price ?? 0,
            'cutting_fee' => $cuttingFee?->fee_amount ?? 0,
            'quantity' => $quantity,
            'sheet_subtotal' => $includeSheets ? ($sheetPrice?->unit_price ?? 0) * $quantity : 0,
            'cutting_subtotal' => ($cuttingFee?->fee_amount ?? 0) * $quantity,
            'has_pricing' => $sheetPrice && $cuttingFee
        ];

        $result['subtotal'] = $result['sheet_subtotal'] + $result['cutting_subtotal'];

        return $result;
    }

    /**
     * Couleur par défaut selon le matériau
     */
    // private function getDefaultColor(): string
    // {
    //     return match (strtolower($this->name)) {
    //         'acier noir', 'acier' => '#2D3748',
    //         'galva', 'galvanisé' => '#A0AEC0',
    //         'inox 304', 'inox' => '#E2E8F0',
    //         'aluminium' => '#CBD5E0',
    //         default => '#4A5568'
    //     };
    // }

    // =============================================================================
    // BOOT METHODS
    // =============================================================================

    protected static function boot()
    {
        parent::boot();

        // Auto-génération du slug si vide
        static::creating(function ($material) {
            if (empty($material->slug)) {
                $material->slug = Str::slug($material->name);
            }
        });

        static::updating(function ($material) {
            if ($material->isDirty('name') && empty($material->slug)) {
                $material->slug = Str::slug($material->name);
            }
        });
    }











     // =============================================================================
    // NOUVEAUX SCOPES (à ajouter dans la section SCOPES)
    // =============================================================================

    /**
     * Scope pour charger automatiquement les compteurs nécessaires à l'interface
     */
    public function scopeWithCounts(Builder $query): Builder
    {
        return $query->withCount([
            'sheetPrices',
            'cuttingFees', 
            'quoteLines'
        ]);
    }

    /**
     * Scope pour les filtres de l'interface (compléter le scope search existant)
     */
    public function scopeFilterByPricing(Builder $query, string $filter): Builder
    {
        return match($filter) {
            'complete' => $query->whereHas('sheetPrices')
                               ->whereHas('cuttingFees'),
            'incomplete' => $query->where(function($q) {
                $q->whereDoesntHave('sheetPrices')
                  ->orWhereDoesntHave('cuttingFees');
            }),
            default => $query
        };
    }

    // =============================================================================
    // NOUVELLES MÉTHODES MÉTIER (à ajouter dans la section MÉTHODES MÉTIER)
    // =============================================================================

    /**
     * Vérifie si le matériau peut être supprimé (pas utilisé dans des devis)
     */
    public function canBeDeleted(): bool
    {
        return $this->quoteLines()->count() === 0;
    }

    /**
     * Obtient les informations de suppression pour l'interface
     */
    public function getDeletionInfo(): array
    {
        $quoteLinesCount = $this->quoteLines()->count();
        
        return [
            'can_delete' => $quoteLinesCount === 0,
            'usage_count' => $quoteLinesCount,
            'blocking_reason' => $quoteLinesCount > 0 
                ? "Ce matériau est utilisé dans {$quoteLinesCount} ligne(s) de devis."
                : null
        ];
    }

    /**
     * Formate les données pour Alpine.js (utilisé dans le contrôleur)
     */
    public function toAlpineFormat(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'color_code' => $this->color_code,
            'active' => $this->active,
            'sort_order' => $this->sort_order,
            'sheet_prices_count' => $this->sheet_prices_count ?? $this->sheetPrices()->count(),
            'cutting_fees_count' => $this->cutting_fees_count ?? $this->cuttingFees()->count(),
            'quote_lines_count' => $this->quote_lines_count ?? $this->quoteLines()->count(),
            'has_complete_pricing' => $this->hasPricing(),
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),
            'created_at_human' => $this->created_at->diffForHumans(),
        ];
    }


    /**
     * Relation avec les tailles de plaque à travers les prix
     * Permet d'accéder à toutes les tailles disponibles pour ce matériau
     * 
     * @return \Illuminate\Database\Eloquent\Relations\HasManyThrough
     */
    public function sheetSizes()
    {
        return $this->hasManyThrough(
            SheetSize::class,
            SheetPrice::class,
            'material_id', // Clé étrangère dans sheet_prices
            'id', // Clé primaire dans sheet_sizes
            'id', // Clé primaire dans materials
            'size_id' // Clé étrangère dans sheet_prices
        );
    }








    // =============================================================================
    // MISE À JOUR DE LA MÉTHODE getDefaultColor() 
    // (pour gérer plus de cas et avoir des couleurs plus modernes)
    // =============================================================================

    /**
     * Couleur par défaut selon le matériau (version améliorée)
     */
    private function getDefaultColor(): string
    {
        $name = strtolower($this->name ?? '');
        
        return match (true) {
            str_contains($name, 'acier noir') || str_contains($name, 'acier') => '#1A202C',
            str_contains($name, 'galva') || str_contains($name, 'galvanisé') => '#4A5568',
            str_contains($name, 'inox') || str_contains($name, '304') => '#718096',
            str_contains($name, 'aluminium') || str_contains($name, 'alu') => '#A0AEC0',
            str_contains($name, 'cuivre') => '#D69E2E',
            str_contains($name, 'bronze') => '#C05621',
            str_contains($name, 'laiton') => '#ECC94B',
            default => '#4A5568'
        };
    }
}