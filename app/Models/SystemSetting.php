<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

class SystemSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'category',
        'display_name',
        'description',
        'value',
        'type',
        'validation_rules',
        'allowed_values',
        'default_value',
        'is_required',
        'is_encrypted',
        'is_public',
        'required_permission',
        'is_system',
        'requires_restart',
        'sort_order',
        'help_text',
        'updated_by',
        'update_reason'
    ];

    protected $casts = [
        'allowed_values' => 'array',
        'is_required' => 'boolean',
        'is_encrypted' => 'boolean',
        'is_public' => 'boolean',
        'is_system' => 'boolean',
        'requires_restart' => 'boolean',
        'sort_order' => 'integer'
    ];

    protected $attributes = [
        'is_required' => false,
        'is_encrypted' => false,
        'is_public' => false,
        'is_system' => false,
        'requires_restart' => false,
        'sort_order' => 0
    ];

    // =============================================================================
    // RELATIONS
    // =============================================================================

    /**
     * Utilisateur qui a fait la dernière modification
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // =============================================================================
    // SCOPES
    // =============================================================================

    /**
     * Scope par catégorie
     */
    public function scopeByCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }

    /**
     * Scope pour paramètres publics
     */
    public function scopePublic(Builder $query): Builder
    {
        return $query->where('is_public', true);
    }

    /**
     * Scope pour paramètres système
     */
    public function scopeSystem(Builder $query): Builder
    {
        return $query->where('is_system', true);
    }

    /**
     * Scope pour paramètres modifiables
     */
    public function scopeEditable(Builder $query): Builder
    {
        return $query->where('is_system', false);
    }

    /**
     * Scope ordonné
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('category')
                    ->orderBy('sort_order')
                    ->orderBy('display_name');
    }

    // =============================================================================
    // ACCESSORS & MUTATORS
    // =============================================================================

    /**
     * Déchiffre la valeur si nécessaire
     */
    public function getValueAttribute(?string $value): mixed
    {
        if (!$value) return $this->getDefaultValue();
        
        if ($this->is_encrypted && $value) {
            try {
                $value = Crypt::decryptString($value);
            } catch (\Exception $e) {
                return $this->getDefaultValue();
            }
        }
        
        return $this->castValue($value);
    }

    /**
     * Chiffre la valeur si nécessaire
     */
    public function setValueAttribute(?string $value): void
    {
        if ($value === null) {
            $this->attributes['value'] = null;
            return;
        }
        
        if ($this->is_encrypted) {
            $value = Crypt::encryptString($value);
        }
        
        $this->attributes['value'] = $value;
    }

    /**
     * Type lisible
     */
    public function getTypeLabelAttribute(): string
    {
        return match($this->type) {
            'string' => 'Texte',
            'integer' => 'Nombre entier',
            'decimal' => 'Nombre décimal',
            'boolean' => 'Vrai/Faux',
            'json' => 'JSON',
            'date' => 'Date',
            'datetime' => 'Date et heure',
            'email' => 'Email',
            'url' => 'URL',
            'file_path' => 'Chemin de fichier',
            default => ucfirst($this->type)
        };
    }

    /**
     * Valeur formatée pour affichage
     */
    public function getFormattedValueAttribute(): string
    {
        $value = $this->value;
        
        if ($this->is_encrypted && $value) {
            return '••••••••';
        }
        
        return match($this->type) {
            'boolean' => $value ? 'Oui' : 'Non',
            'json' => json_encode($value, JSON_PRETTY_PRINT),
            'decimal' => number_format($value, 2),
            default => (string) $value
        };
    }

    // =============================================================================
    // MÉTHODES MÉTIER
    // =============================================================================

    /**
     * Obtient la valeur par défaut typée
     */
    public function getDefaultValue(): mixed
    {
        if (!$this->default_value) return null;
        
        return $this->castValue($this->default_value);
    }

    /**
     * Cast la valeur selon le type
     */
    private function castValue($value): mixed
    {
        return match($this->type) {
            'integer' => (int) $value,
            'decimal' => (float) $value,
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'json' => is_string($value) ? json_decode($value, true) : $value,
            'date' => $value ? \Carbon\Carbon::parse($value)->toDateString() : null,
            'datetime' => $value ? \Carbon\Carbon::parse($value) : null,
            default => (string) $value
        };
    }

    /**
     * Valide la valeur selon les règles définies
     */
    public function validateValue($value): array
    {
        $errors = [];
        
        // Vérification obligatoire
        if ($this->is_required && ($value === null || $value === '')) {
            $errors[] = 'Ce paramètre est obligatoire';
        }
        
        // Vérification des valeurs autorisées
        if ($this->allowed_values && !in_array($value, $this->allowed_values)) {
            $errors[] = 'Valeur non autorisée. Valeurs possibles: ' . implode(', ', $this->allowed_values);
        }
        
        // Validation selon le type
        switch ($this->type) {
            case 'integer':
                if ($value !== null && !is_numeric($value)) {
                    $errors[] = 'Doit être un nombre entier';
                }
                break;
                
            case 'decimal':
                if ($value !== null && !is_numeric($value)) {
                    $errors[] = 'Doit être un nombre décimal';
                }
                break;
                
            case 'email':
                if ($value && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = 'Doit être une adresse email valide';
                }
                break;
                
            case 'url':
                if ($value && !filter_var($value, FILTER_VALIDATE_URL)) {
                    $errors[] = 'Doit être une URL valide';
                }
                break;
                
            case 'json':
                if ($value && is_string($value) && json_decode($value) === null) {
                    $errors[] = 'Doit être un JSON valide';
                }
                break;
        }
        
        return $errors;
    }

    /**
     * Met à jour la valeur avec validation
     */
    public function updateValue($value, ?string $reason = null): bool
    {
        $errors = $this->validateValue($value);
        
        if (!empty($errors)) {
            throw new \InvalidArgumentException('Validation échouée: ' . implode(', ', $errors));
        }
        
        $this->value = $value;
        $this->updated_by = auth()->id();
        $this->update_reason = $reason;
        
        $saved = $this->save();
        
        if ($saved) {
            $this->clearCache();
        }
        
        return $saved;
    }

    /**
     * Efface le cache pour ce paramètre
     */
    public function clearCache(): void
    {
        Cache::forget("setting.{$this->key}");
        Cache::forget("settings.{$this->category}");
    }

    // =============================================================================
    // MÉTHODES STATIQUES
    // =============================================================================

    /**
     * Obtient une valeur de paramètre par sa clé
     */
    public static function get(string $key, $default = null): mixed
    {
        return Cache::remember("setting.{$key}", 3600, function () use ($key, $default) {
            $setting = static::where('key', $key)->first();
            return $setting ? $setting->value : $default;
        });
    }

    /**
     * Définit une valeur de paramètre
     */
    public static function set(string $key, $value, ?string $reason = null): bool
    {
        $setting = static::where('key', $key)->first();
        
        if (!$setting) {
            throw new \InvalidArgumentException("Paramètre '{$key}' non trouvé");
        }
        
        return $setting->updateValue($value, $reason);
    }

    /**
     * Obtient tous les paramètres d'une catégorie
     */
    public static function getByCategory(string $category): array
    {
        return Cache::remember("settings.{$category}", 3600, function () use ($category) {
            return static::byCategory($category)
                         ->pluck('value', 'key')
                         ->toArray();
        });
    }

    /**
     * Obtient les paramètres publics pour le frontend
     */
    public static function getPublicSettings(): array
    {
        return Cache::remember('settings.public', 3600, function () {
            return static::public()
                         ->pluck('value', 'key')
                         ->toArray();
        });
    }

    /**
     * Crée les paramètres par défaut du système
     */
    public static function createDefaults(): void
    {
        $defaults = [
            // Entreprise
            [
                'key' => 'company_name',
                'category' => 'company',
                'display_name' => 'Nom de l\'entreprise',
                'description' => 'Nom officiel de l\'entreprise',
                'value' => 'DYM Manufacture',
                'type' => 'string',
                'is_required' => true,
                'is_public' => true,
                'sort_order' => 1
            ],
            [
                'key' => 'company_address',
                'category' => 'company',
                'display_name' => 'Adresse',
                'description' => 'Adresse complète de l\'entreprise',
                'value' => 'Abidjan, Côte d\'Ivoire',
                'type' => 'string',
                'is_public' => true,
                'sort_order' => 2
            ],
            
            // Tarification
            [
                'key' => 'laser_cost_per_second',
                'category' => 'pricing',
                'display_name' => 'Coût laser par seconde',
                'description' => 'Coût en FCFA par seconde d\'utilisation laser',
                'value' => '10',
                'type' => 'decimal',
                'default_value' => '10',
                'is_required' => true,
                'sort_order' => 1
            ],
            [
                'key' => 'default_tva_rate',
                'category' => 'pricing',
                'display_name' => 'Taux TVA par défaut',
                'description' => 'Taux de TVA par défaut en pourcentage',
                'value' => '18',
                'type' => 'decimal',
                'default_value' => '18',
                'is_required' => true,
                'sort_order' => 2
            ],
            
            // Système
            [
                'key' => 'quote_validity_days',
                'category' => 'system',
                'display_name' => 'Validité des devis (jours)',
                'description' => 'Nombre de jours de validité par défaut des devis',
                'value' => '30',
                'type' => 'integer',
                'default_value' => '30',
                'is_required' => true,
                'sort_order' => 1
            ]
        ];

        foreach ($defaults as $default) {
            static::firstOrCreate(
                ['key' => $default['key']],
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

        static::saved(function ($setting) {
            $setting->clearCache();
        });

        static::deleted(function ($setting) {
            $setting->clearCache();
        });
    }
}