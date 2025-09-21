<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class QuoteHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'quote_id',
        'user_id',
        'action',
        'old_status',
        'new_status',
        'old_total',
        'new_total',
        'old_values',
        'new_values',
        'changed_fields',
        'description',
        'notes',
        'ip_address',
        'user_agent',
        'request_data',
        'application_version',
        'is_automated',
        'automation_source'
    ];

    protected $casts = [
        'old_total' => 'decimal:2',
        'new_total' => 'decimal:2',
        'old_values' => 'array',
        'new_values' => 'array',
        'changed_fields' => 'array',
        'request_data' => 'array',
        'is_automated' => 'boolean'
    ];

    protected $attributes = [
        'is_automated' => false
    ];

    // =============================================================================
    // RELATIONS
    // =============================================================================

    /**
     * Devis concerné
     */
    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    /**
     * Utilisateur qui a effectué l'action
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // =============================================================================
    // SCOPES
    // =============================================================================

    /**
     * Scope par action
     */
    public function scopeByAction(Builder $query, string $action): Builder
    {
        return $query->where('action', $action);
    }

    /**
     * Scope pour actions automatisées
     */
    public function scopeAutomated(Builder $query): Builder
    {
        return $query->where('is_automated', true);
    }

    /**
     * Scope pour actions manuelles
     */
    public function scopeManual(Builder $query): Builder
    {
        return $query->where('is_automated', false);
    }

    /**
     * Scope pour une période donnée
     */
    public function scopeBetweenDates(Builder $query, Carbon $start, Carbon $end): Builder
    {
        return $query->whereBetween('created_at', [$start, $end]);
    }

    /**
     * Scope pour changements de statut
     */
    public function scopeStatusChanges(Builder $query): Builder
    {
        return $query->where('action', 'status_changed');
    }

    /**
     * Scope pour modifications de prix
     */
    public function scopePriceChanges(Builder $query): Builder
    {
        return $query->whereNotNull('old_total')
                    ->whereNotNull('new_total')
                    ->whereColumn('old_total', '!=', 'new_total');
    }

    // =============================================================================
    // ACCESSORS & MUTATORS
    // =============================================================================

    /**
     * Action lisible
     */
    public function getActionLabelAttribute(): string
    {
        return match($this->action) {
            'created' => 'Création',
            'updated' => 'Modification',
            'status_changed' => 'Changement de statut',
            'line_added' => 'Ligne ajoutée',
            'line_updated' => 'Ligne modifiée',
            'line_removed' => 'Ligne supprimée',
            'dxf_uploaded' => 'Fichier DXF uploadé',
            'laser_time_imported' => 'Temps laser importé',
            'pricing_updated' => 'Tarifs mis à jour',
            'sent_to_client' => 'Envoyé au client',
            'client_response' => 'Réponse client',
            'pdf_generated' => 'PDF généré',
            'exported' => 'Données exportées',
            'cancelled' => 'Annulation',
            'archived' => 'Archivage',
            default => ucfirst($this->action)
        };
    }

    /**
     * Changement de prix formaté
     */
    public function getFormattedPriceChangeAttribute(): ?string
    {
        if (!$this->old_total || !$this->new_total) return null;
        
        $change = $this->new_total - $this->old_total;
        $changeFormatted = number_format(abs($change), 0, ',', ' ') . ' FCFA';
        
        if ($change > 0) {
            return "+{$changeFormatted}";
        } elseif ($change < 0) {
            return "-{$changeFormatted}";
        }
        
        return 'Aucun changement';
    }

    /**
     * Date formatée
     */
    public function getFormattedDateAttribute(): string
    {
        return $this->created_at->format('d/m/Y H:i:s');
    }

    /**
     * Utilisateur formaté
     */
    public function getFormattedUserAttribute(): string
    {
        if ($this->is_automated) {
            return "Système ({$this->automation_source})";
        }
        
        return $this->user ? $this->user->name : 'Utilisateur supprimé';
    }

    // =============================================================================
    // MÉTHODES MÉTIER
    // =============================================================================

    /**
     * Vérifie si c'est un changement important
     */
    public function isSignificantChange(): bool
    {
        return in_array($this->action, [
            'status_changed',
            'laser_time_imported',
            'sent_to_client',
            'client_response',
            'cancelled'
        ]) || $this->hasPriceChange();
    }

    /**
     * Vérifie s'il y a un changement de prix
     */
    public function hasPriceChange(): bool
    {
        return $this->old_total && $this->new_total && 
               $this->old_total != $this->new_total;
    }

    /**
     * Obtient les champs modifiés avec leurs anciennes et nouvelles valeurs
     */
    public function getChangedFieldsDetails(): array
    {
        if (!$this->changed_fields || !$this->old_values || !$this->new_values) {
            return [];
        }
        
        $details = [];
        
        foreach ($this->changed_fields as $field) {
            $details[$field] = [
                'field' => $field,
                'old_value' => $this->old_values[$field] ?? null,
                'new_value' => $this->new_values[$field] ?? null,
                'label' => $this->getFieldLabel($field)
            ];
        }
        
        return $details;
    }

    /**
     * Obtient le label d'un champ
     */
    private function getFieldLabel(string $field): string
    {
        return match($field) {
            'status' => 'Statut',
            'total_ht' => 'Total HT',
            'total_ttc' => 'Total TTC',
            'laser_time_seconds' => 'Temps laser',
            'client_provides_sheets' => 'Mode feuilles',
            'preparation_fee_id' => 'Frais de préparation',
            'discount_rate' => 'Taux de remise',
            'notes' => 'Notes',
            'client_notes' => 'Notes client',
            default => ucfirst(str_replace('_', ' ', $field))
        };
    }

    /**
     * Résumé de l'action
     */
    public function getSummary(): string
    {
        if ($this->description) {
            return $this->description;
        }
        
        return match($this->action) {
            'created' => 'Devis créé',
            'status_changed' => "Statut changé de '{$this->old_status}' vers '{$this->new_status}'",
            'laser_time_imported' => 'Temps laser importé et devis finalisé',
            'sent_to_client' => 'Devis envoyé au client',
            'client_response' => 'Réponse reçue du client',
            default => $this->action_label
        };
    }

    // =============================================================================
    // MÉTHODES STATIQUES
    // =============================================================================

    /**
     * Log une action de devis
     */
    public static function logAction(
        Quote $quote, 
        string $action, 
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $description = null
    ): self {
        $changedFields = [];
        
        if ($oldValues && $newValues) {
            $changedFields = array_keys(array_diff_assoc($newValues, $oldValues));
        }
        
        return static::create([
            'quote_id' => $quote->id,
            'user_id' => auth()->id(),
            'action' => $action,
            'old_status' => $oldValues['status'] ?? null,
            'new_status' => $newValues['status'] ?? null,
            'old_total' => $oldValues['total_ttc'] ?? null,
            'new_total' => $newValues['total_ttc'] ?? null,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'changed_fields' => $changedFields,
            'description' => $description,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'application_version' => config('app.version')
        ]);
    }

    /**
     * Obtient l'historique d'un devis avec pagination
     */
    public static function getQuoteHistory(Quote $quote, int $perPage = 20)
    {
        return static::where('quote_id', $quote->id)
                    ->with('user')
                    ->orderBy('created_at', 'desc')
                    ->paginate($perPage);
    }

    /**
     * Statistiques d'activité
     */
    public static function getActivityStats(Carbon $start, Carbon $end): array
    {
        $histories = static::betweenDates($start, $end);
        
        return [
            'total_actions' => $histories->count(),
            'unique_quotes' => $histories->distinct('quote_id')->count(),
            'unique_users' => $histories->where('is_automated', false)->distinct('user_id')->count(),
            'status_changes' => $histories->statusChanges()->count(),
            'price_changes' => $histories->priceChanges()->count(),
            'automated_actions' => $histories->automated()->count(),
            'actions_by_type' => $histories->selectRaw('action, COUNT(*) as count')
                                         ->groupBy('action')
                                         ->pluck('count', 'action')
                                         ->toArray()
        ];
    }

    // =============================================================================
    // BOOT METHODS
    // =============================================================================

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($history) {
            // Auto-détection des actions automatisées
            if (!$history->user_id && !$history->is_automated) {
                $history->is_automated = true;
                $history->automation_source = 'system';
            }
        });
    }
}