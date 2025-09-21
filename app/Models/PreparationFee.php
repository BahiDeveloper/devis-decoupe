<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class PreparationFee extends Model
{
    use HasFactory;

    protected $fillable = [
        'level',
        'display_name',
        'description',
        'fee_amount',
        'active',
        'sort_order',
        'effective_from',
        'effective_until'
    ];

    protected $casts = [
        'fee_amount' => 'decimal:2',
        'active' => 'boolean',
        'sort_order' => 'integer',
        'effective_from' => 'date',
        'effective_until' => 'date'
    ];

    protected $attributes = [
        'active' => true,
        'sort_order' => 0
    ];

    // =============================================================================
    // RELATIONS
    // =============================================================================

    /**
     * Devis utilisant ce type de préparation
     */
    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class);
    }

    // =============================================================================
    // SCOPES
    // =============================================================================

    /**
     * Scope pour frais actifs
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    /**
     * Scope pour frais valides à une date donnée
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
     * Scope pour ordonner par ordre d'affichage
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('fee_amount');
    }

    /**
     * Scope par level
     */
    public function scopeByLevel(Builder $query, string $level): Builder
    {
        return $query->where('level', $level);
    }

    // =============================================================================
    // ACCESSORS & MUTATORS
    // =============================================================================

    /**
     * Montant formaté
     */
    public function getFormattedAmountAttribute(): string
    {
        return number_format($this->fee_amount, 0, ',', ' ') . ' FCFA HT';
    }

    /**
     * Label du niveau
     */
    public function getLevelLabelAttribute(): string
    {
        return match($this->level) {
            'ready' => 'Fichier prêt',
            'adjustment' => 'Ajustements nécessaires',
            'vectorization' => 'Vectorisation complexe',
            // default => $this->display_name
            default => $this->level
        };
    }

    /**
     * Description courte
     */
    public function getShortDescriptionAttribute(): string
    {
        return $this->display_name . ' - ' . $this->formatted_amount;
    }

    /**
     * Vérifie si c'est gratuit
     */
    public function getIsFreeAttribute(): bool
    {
        return $this->fee_amount == 0;
    }

    // =============================================================================
    // MÉTHODES MÉTIER
    // =============================================================================

    /**
     * Vérifie si ce frais est valide à une date donnée
     */
    public function isValidAt(Carbon $date = null): bool
    {
        $date = $date ?? now();
        
        return $this->active && 
               $this->effective_from <= $date &&
               ($this->effective_until === null || $this->effective_until >= $date);
    }

    /**
     * Obtient les statistiques d'utilisation
     */
    public function getUsageStats(): array
    {
        $quotes = $this->quotes();
        
        return [
            'total_quotes' => $quotes->count(),
            'recent_quotes' => $quotes->where('created_at', '>=', now()->subDays(30))->count(),
            'total_revenue' => $quotes->sum('preparation_fee_amount'),
            'average_quote_value' => $quotes->avg('total_ttc') ?? 0
        ];
    }

    /**
     * Clone ce frais pour une nouvelle période
     */
    public function cloneForNewPeriod(Carbon $newEffectiveFrom, ?float $newAmount = null): self
    {
        $clone = $this->replicate();
        $clone->effective_from = $newEffectiveFrom;
        $clone->effective_until = null;
        
        if ($newAmount !== null) {
            $clone->fee_amount = $newAmount;
        }
        
        return $clone;
    }

    // =============================================================================
    // MÉTHODES STATIQUES
    // =============================================================================

    /**
     * Obtient le frais par défaut (fichier prêt)
     */
    public static function getDefault(): ?self
    {
        return static::active()
                    ->validAt()
                    ->byLevel('ready')
                    ->first();
    }

    /**
     * Obtient tous les frais disponibles pour sélection
     */
    public static function getAvailableOptions(): \Illuminate\Database\Eloquent\Collection
    {
        return static::active()
                    ->validAt()
                    ->ordered()
                    ->get();
    }

    /**
     * Trouve un frais par son level
     */
    public static function findByLevel(string $level): ?self
    {
        return static::active()
                    ->validAt()
                    ->byLevel($level)
                    ->first();
    }

    /**
     * Crée les frais de préparation par défaut
     */
    public static function createDefaults(): void
    {
        $defaults = [
            [
                'level' => 'ready',
                'display_name' => 'Fichier prêt',
                'description' => 'Fichier DXF prêt à l\'utilisation, aucune préparation nécessaire',
                'fee_amount' => 0,
                'sort_order' => 1
            ],
            [
                'level' => 'adjustment',
                'display_name' => 'Ajustements / Imbrication',
                'description' => 'Ajustements mineurs et optimisation de l\'imbrication des pièces',
                'fee_amount' => 10000,
                'sort_order' => 2
            ],
            [
                'level' => 'vectorization',
                'display_name' => 'Vectorisation complexe',
                'description' => 'Vectorisation complète et préparation avancée du fichier',
                'fee_amount' => 15000,
                'sort_order' => 3
            ]
        ];

        foreach ($defaults as $default) {
            static::firstOrCreate(
                ['level' => $default['level']],
                $default
            );
        }
    }

    // =============================================================================
    // BOOT METHODS
    // =============================================================================

    protected static function boot()
    {
        parent::boot();

        // Validation de l'unicité du level actif
        static::saving(function ($preparationFee) {
            if ($preparationFee->active) {
                $existing = static::where('level', $preparationFee->level)
                                 ->where('active', true)
                                 ->where('id', '!=', $preparationFee->id ?? 0)
                                 ->validAt()
                                 ->exists();

                if ($existing) {
                    throw new \InvalidArgumentException(
                        'Il existe déjà un frais de préparation actif pour ce niveau.'
                    );
                }
            }
        });
    }
}