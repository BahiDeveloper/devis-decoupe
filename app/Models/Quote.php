<?php

namespace App\Models;

use Carbon\Carbon;
use Spatie\Activitylog\LogOptions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Quote extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'quote_number',
        'client_id',
        'user_id',
        'status',
        'client_provides_sheets',
        'preparation_fee_id',
        'laser_time_seconds',
        'laser_cost_per_second',
        'subtotal_sheets',
        'subtotal_cutting',
        'subtotal_laser',
        'preparation_fee_amount',
        'total_ht',
        'tva_rate',
        'tva_amount',
        'total_ttc',
        'discount_rate',
        'discount_amount',
        'valid_until',
        'sent_at',
        'accepted_at',
        'completed_at',
        'notes',
        'client_notes',
        'metadata'
    ];

    protected $casts = [
        'client_provides_sheets' => 'boolean',
        'laser_time_seconds' => 'decimal:2',
        'laser_cost_per_second' => 'decimal:2',
        'subtotal_sheets' => 'decimal:2',
        'subtotal_cutting' => 'decimal:2',
        'subtotal_laser' => 'decimal:2',
        'preparation_fee_amount' => 'decimal:2',
        'total_ht' => 'decimal:2',
        'tva_rate' => 'decimal:2',
        'tva_amount' => 'decimal:2',
        'total_ttc' => 'decimal:2',
        'discount_rate' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'valid_until' => 'datetime',
        'sent_at' => 'datetime',
        'accepted_at' => 'datetime',
        'completed_at' => 'datetime',
        'metadata' => 'array'
    ];

    protected $attributes = [
        'client_provides_sheets' => false,
        'laser_cost_per_second' => 10,
        'status' => 'brouillon',
        'tva_rate' => 18,
        'discount_rate' => 0
    ];

    // =============================================================================
    // RELATIONS
    // =============================================================================

    /**
     * Client du devis
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Utilisateur créateur
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id'); 
    }

    /**
     * Frais de préparation
     */
    public function preparationFee(): BelongsTo
    {
        return $this->belongsTo(PreparationFee::class);
    }

    /**
     * Lignes du devis
     */
    public function lines(): HasMany
    {
        return $this->hasMany(QuoteLine::class)->orderBy('sort_order');
    }

    /**
     * Fichiers DXF associés
     */
    public function dxfFiles(): HasMany
    {
        return $this->hasMany(DxfFile::class)->orderBy('uploaded_at');
    }

    /**
     * Historique des modifications
     */
    public function histories(): HasMany
    {
        return $this->hasMany(QuoteHistory::class)->orderBy('created_at', 'desc');
    }

    // =============================================================================
    // SCOPES
    // =============================================================================

    /**
     * Scope par statut
     */
    public function scopeByStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * Scope pour devis provisoires (sans temps laser)
     */
    public function scopeProvisional(Builder $query): Builder
    {
        return $query->where('status', 'provisoire')
                    ->whereNull('laser_time_seconds');
    }

    /**
     * Scope pour devis définitifs
     */
    public function scopeDefinitive(Builder $query): Builder
    {
        return $query->whereIn('status', ['definitif', 'envoye', 'accepte']);
    }

    /**
     * Scope par mode feuilles
     */
    public function scopeBySheetMode(Builder $query, bool $clientProvidesSheets): Builder
    {
        return $query->where('client_provides_sheets', $clientProvidesSheets);
    }

    /**
     * Scope pour recherche
     */
    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->where('quote_number', 'like', "%{$search}%")
                    ->orWhereHas('client', function ($q) use ($search) {
                        $q->where('company_name', 'like', "%{$search}%")
                          ->orWhere('contact_name', 'like', "%{$search}%");
                    });
    }

    /**
     * Scope pour période
     */
    public function scopeBetweenDates(Builder $query, Carbon $start, Carbon $end): Builder
    {
        return $query->whereBetween('created_at', [$start, $end]);
    }

    // =============================================================================
    // ACCESSORS & MUTATORS
    // =============================================================================

    /**
     * Numéro formaté
     */
    public function getFormattedNumberAttribute(): string
    {
        return 'DV-' . str_pad($this->id, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Statut lisible
     */
    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'brouillon' => 'Brouillon',
            'provisoire' => 'Provisoire',
            'en_attente_dxf' => 'En attente DXF',
            'en_attente_temps' => 'En attente analyse',
            'definitif' => 'Définitif',
            'envoye' => 'Envoyé',
            'accepte' => 'Accepté',
            'refuse' => 'Refusé',
            'expire' => 'Expiré',
            'annule' => 'Annulé',
            default => ucfirst($this->status)
        };
    }

    /**
     * Mode feuilles lisible
     */
    public function getSheetModeAttribute(): string
    {
        return $this->client_provides_sheets ? 'Client fournit' : 'DYM fournit';
    }

    /**
     * Total formaté
     */
    public function getFormattedTotalAttribute(): string
    {
        return number_format($this->total_ttc, 0, ',', ' ') . ' FCFA TTC';
    }

    /**
     * Vérifie si le devis est modifiable
     */
    public function getIsEditableAttribute(): bool
    {
        return in_array($this->status, ['brouillon', 'provisoire']);
    }

    /**
     * Vérifie si le devis peut recevoir un fichier DXF
     */
    public function getCanReceiveDxfAttribute(): bool
    {
        return in_array($this->status, ['provisoire', 'en_attente_dxf', 'en_attente_temps']);
    }

    /**
     * Vérifie si le devis est finalisé
     */
    public function getIsFinalizedAttribute(): bool
    {
        return in_array($this->status, ['definitif', 'envoye', 'accepte']);
    }

    // =============================================================================
    // MÉTHODES MÉTIER PRINCIPALES
    // =============================================================================

    /**
     * Calcule tous les totaux du devis
     */
    public function calculateTotals(): void
    {
        // Recalcul des sous-totaux des lignes
        $this->subtotal_sheets = $this->lines->sum('sheet_subtotal');
        $this->subtotal_cutting = $this->lines->sum('cutting_subtotal');
        
        // Calcul temps laser
        $this->subtotal_laser = $this->laser_time_seconds 
            ? $this->laser_time_seconds * $this->laser_cost_per_second 
            : 0;

        // Frais de préparation
        $this->preparation_fee_amount = $this->preparationFee?->fee_amount ?? 0;

        // Total HT avant remise
        $totalBeforeDiscount = $this->subtotal_sheets + 
                              $this->subtotal_cutting + 
                              $this->subtotal_laser + 
                              $this->preparation_fee_amount;

        // Application remise
        $this->discount_amount = $totalBeforeDiscount * ($this->discount_rate / 100);
        $this->total_ht = $totalBeforeDiscount - $this->discount_amount;

        // TVA et total TTC
        $this->tva_amount = $this->total_ht * ($this->tva_rate / 100);
        $this->total_ttc = $this->total_ht + $this->tva_amount;
    }

    /**
     * Finalise le devis avec le temps laser
     */
    public function finalizeWithLaserTime(float $laserTimeSeconds): void
    {
        $this->laser_time_seconds = $laserTimeSeconds;
        $this->calculateTotals();
        $this->status = 'definitif';
        $this->completed_at = now();
        $this->save();

        // Log dans l'historique
        $this->logHistory('laser_time_imported', [
            'laser_time_seconds' => $laserTimeSeconds,
            'new_total' => $this->total_ttc
        ]);
    }

    /**
     * Envoie le devis au client
     */
    public function sendToClient(): void
    {
        if (!$this->is_finalized) {
            throw new \InvalidArgumentException('Le devis doit être finalisé avant envoi');
        }

        $this->status = 'envoye';
        $this->sent_at = now();
        $this->save();

        $this->logHistory('sent_to_client');
    }

    /**
     * Marque le devis comme accepté
     */
    public function markAsAccepted(): void
    {
        $this->status = 'accepte';
        $this->accepted_at = now();
        $this->save();

        $this->logHistory('client_response', ['response' => 'accepted']);
    }

    /**
     * Duplique le devis
     */
    public function duplicate(): self
    {
        $newQuote = $this->replicate();
        $newQuote->quote_number = $this->generateQuoteNumber();
        $newQuote->status = 'brouillon';
        $newQuote->sent_at = null;
        $newQuote->accepted_at = null;
        $newQuote->completed_at = null;
        $newQuote->laser_time_seconds = null;
        $newQuote->save();

        // Dupliquer les lignes
        foreach ($this->lines as $line) {
            $newLine = $line->replicate();
            $newLine->quote_id = $newQuote->id;
            $newLine->laser_time_confirmed = false;
            $newLine->save();
        }

        return $newQuote;
    }

    /**
     * Log une action dans l'historique
     */
    public function logHistory(string $action, array $data = []): void
    {
        QuoteHistory::create([
            'quote_id' => $this->id,
            'user_id' => auth()->id(),
            'action' => $action,
            'description' => $this->getActionDescription($action),
            'new_values' => $data,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent()
        ]);
    }

    /**
     * Génère un numéro de devis unique
     */
    public static function generateQuoteNumber(): string
    {
        $year = now()->year;
        $month = str_pad(now()->month, 2, '0', STR_PAD_LEFT);
        
        $lastQuote = static::where('quote_number', 'like', "DV-{$year}{$month}%")
                          ->orderBy('quote_number', 'desc')
                          ->first();

        if ($lastQuote) {
            $lastNumber = (int) substr($lastQuote->quote_number, -4);
            $newNumber = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '0001';
        }

        return "DV-{$year}{$month}{$newNumber}";
    }

    /**
     * Description de l'action pour l'historique
     */
    private function getActionDescription(string $action): string
    {
        return match($action) {
            'created' => 'Devis créé',
            'updated' => 'Devis modifié',
            'status_changed' => "Statut changé vers {$this->status_label}",
            'laser_time_imported' => 'Temps laser importé',
            'sent_to_client' => 'Devis envoyé au client',
            'client_response' => 'Réponse client reçue',
            default => "Action: {$action}"
        };
    }

    // =============================================================================
    // BOOT METHODS
    // =============================================================================

    // protected static function boot()
    // {
    //     parent::boot();

    //     static::creating(function ($quote) {
    //         if (empty($quote->quote_number)) {
    //             $quote->quote_number = static::generateQuoteNumber();
    //         }
            
    //         $quote->user_id = $quote->user_id ?? auth()->id();
    //     });

    //     static::created(function ($quote) {
    //         $quote->logHistory('created');
    //     });

    //     static::updating(function ($quote) {
    //         if ($quote->isDirty('status')) {
    //             $quote->logHistory('status_changed', [
    //                 'old_status' => $quote->getOriginal('status'),
    //                 'new_status' => $quote->status
    //             ]);
    //         }
    //     });
    // }
    // protected static function boot()
    // {
    //     parent::boot();

    //     // 🎯 AVANT CRÉATION
    //     static::creating(function ($quote) {
    //         if (empty($quote->quote_number)) {
    //             $quote->quote_number = static::generateQuoteNumber();
    //         }
    //         $quote->user_id = $quote->user_id ?? auth()->id();
    //     });

    //     // 🎯 APRÈS CRÉATION - Log enrichi
    //     static::created(function ($quote) {
    //         // Le log automatique de laravel-activitylog va se déclencher
    //         // Mais on peut ajouter des informations spécifiques
    //         $quote->logCustomActivity('creation', 
    //             "Nouveau devis {$quote->quote_number} créé", 
    //             [
    //                 'initial_status' => $quote->status,
    //                 'client_mode' => $quote->client_provides_sheets ? 'client_fournit' : 'dym_fournit',
    //                 'lines_count' => 0, // Pas encore de lignes à la création
    //             ]
    //         );
    //     });

    //     // 🎯 AVANT MISE À JOUR - Détecter les changements critiques
    //     static::updating(function ($quote) {
    //         // Stocker les changements importants pour le log
    //         $quote->_previous_status = $quote->getOriginal('status');
    //         $quote->_previous_total = $quote->getOriginal('total_ttc');
    //     });

    //     // 🎯 APRÈS MISE À JOUR - Log des changements spéciaux
    //     static::updated(function ($quote) {
    //         // Changement de statut spécial
    //         if ($quote->status !== $quote->_previous_status) {
    //             $quote->logCustomActivity('status_change',
    //                 "Changement de statut : {$quote->getStatusLabel($quote->_previous_status)} → {$quote->status_label}",
    //                 [
    //                     'old_status' => $quote->_previous_status,
    //                     'new_status' => $quote->status,
    //                 ]
    //             );
    //         }
            
    //         // Changement de montant significatif (plus de 1000 FCFA)
    //         $montantDifference = abs(($quote->total_ttc ?? 0) - ($quote->_previous_total ?? 0));
    //         if ($montantDifference > 1000) {
    //             $quote->logCustomActivity('amount_change',
    //                 "Modification importante du montant : {$quote->formatAmount($quote->_previous_total)} → {$quote->formatAmount($quote->total_ttc)}",
    //                 [
    //                     'old_amount' => $quote->_previous_total,
    //                     'new_amount' => $quote->total_ttc,
    //                     'difference' => $montantDifference,
    //                 ]
    //             );
    //         }
    //     });

    //     // 🎯 AVANT SUPPRESSION
    //     static::deleting(function ($quote) {
    //         // Log avant suppression avec toutes les infos
    //         $quote->logCustomActivity('deletion_attempt',
    //             "Tentative de suppression du devis {$quote->quote_number}",
    //             [
    //                 'lines_count' => $quote->lines()->count(),
    //                 'dxf_files_count' => $quote->dxfFiles()->count(),
    //                 'final_amount' => $quote->total_ttc,
    //                 'final_status' => $quote->status,
    //             ]
    //         );
    //     });
    // }
    // DANS LE MODÈLE QUOTE : Remplacez la méthode boot() par celle-ci

    protected static function boot()
    {
        parent::boot();

        // 🎯 AVANT CRÉATION
        static::creating(function ($quote) {
            if (empty($quote->quote_number)) {
                $quote->quote_number = static::generateQuoteNumber();
            }
            $quote->user_id = $quote->user_id ?? auth()->id();
        });

        // 🎯 APRÈS CRÉATION - Log enrichi
        static::created(function ($quote) {
            $quote->logCustomActivity('creation', 
                "Nouveau devis {$quote->quote_number} créé", 
                [
                    'initial_status' => $quote->status,
                    'client_mode' => $quote->client_provides_sheets ? 'client_fournit' : 'dym_fournit',
                    'lines_count' => 0,
                ]
            );
        });

        // 🎯 APRÈS MISE À JOUR - Log des changements spéciaux (SOLUTION SIMPLE)
        static::updated(function ($quote) {
            // ✅ SOLUTION SIMPLE : Récupérer les valeurs directement depuis getOriginal()
            $previousStatus = $quote->getOriginal('status');
            $previousTotal = $quote->getOriginal('total_ttc');
            
            // Changement de statut spécial
            if ($quote->status !== $previousStatus) {
                $quote->logCustomActivity('status_change',
                    "Changement de statut : {$quote->getStatusLabel($previousStatus)} → {$quote->status_label}",
                    [
                        'old_status' => $previousStatus,
                        'new_status' => $quote->status,
                    ]
                );
            }
            
            // Changement de montant significatif (plus de 1000 FCFA)
            $montantDifference = abs(($quote->total_ttc ?? 0) - ($previousTotal ?? 0));
            if ($montantDifference > 1000) {
                $quote->logCustomActivity('amount_change',
                    "Modification importante du montant : {$quote->formatAmount($previousTotal)} → {$quote->formatAmount($quote->total_ttc)}",
                    [
                        'old_amount' => $previousTotal,
                        'new_amount' => $quote->total_ttc,
                        'difference' => $montantDifference,
                    ]
                );
            }
        });

        // 🎯 AVANT SUPPRESSION
        static::deleting(function ($quote) {
            $quote->logCustomActivity('deletion_attempt',
                "Tentative de suppression du devis {$quote->quote_number}",
                [
                    'lines_count' => $quote->lines()->count(),
                    'dxf_files_count' => $quote->dxfFiles()->count(),
                    'final_amount' => $quote->total_ttc,
                    'final_status' => $quote->status,
                ]
            );
        });
    }


   /**** DEBUT BLOC DE GSTION DES TRAçABILITE ********/
    // public function getActivitylogOptions(): LogOptions
    // {
    //     return LogOptions::defaults()
    //         ->logAll() // Log tous les attributs
    //         ->logOnlyDirty() // Seulement les champs modifiés
    //         ->dontSubmitEmptyLogs() // Pas de log si rien n'a changé
    //         ->setDescriptionForEvent(fn(string $eventName) => $this->getEventDescription($eventName));
    // }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll() // Log tous les attributs du modèle
            ->logOnlyDirty() // Seulement les champs qui ont vraiment changé
            ->dontSubmitEmptyLogs() // Pas de log si aucun changement
            ->useLogName('devis') // Nom du log pour filtrer facilement
            ->setDescriptionForEvent(fn(string $eventName) => $this->getDetailedEventDescription($eventName))
            // 🎯 Attributs sensibles à surveiller particulièrement
            ->logExcept(['updated_at']) // Exclure updated_at pour éviter le bruit
            ->submitEmptyLogs(); // Finalement on veut tout tracker
    }


    /**
     * 🆕 DESCRIPTIONS DÉTAILLÉES EN FRANÇAIS AVEC CONTEXTE
     * Génère des descriptions riches avec toutes les informations importantes
     */
    public function getDetailedEventDescription(string $event): string
    {
        $user = auth()->user();
        $userName = $user ? $user->name : 'Système';
        $clientName = $this->client ? ($this->client->company_name ?? $this->client->name) : 'Client inconnu';
        $amount = $this->formatAmount($this->total_ttc ?? 0);
        
        switch ($event) {
            case 'created':
                return "Création du devis {$this->quote_number} pour {$clientName} ({$amount}) par {$userName}";
                
            case 'updated':
                return $this->getUpdateDescription($userName, $clientName);
                
            case 'deleted':
                return "Suppression définitive du devis {$this->quote_number} ({$clientName}, {$amount}) par {$userName}";
                
            default:
                return "Action {$event} sur le devis {$this->quote_number} par {$userName}";
        }
    }


    /**
     * 🆕 DESCRIPTION INTELLIGENTE DES MODIFICATIONS
     * Analyse les changements et génère une description pertinente
     */
    private function getUpdateDescription(string $userName, string $clientName): string
    {
        $changes = [];
        $importantFields = [
            'status' => 'Statut',
            'total_ttc' => 'Montant total',
            'client_id' => 'Client',
            'client_provides_sheets' => 'Mode feuilles',
            'laser_time_seconds' => 'Temps laser',
            'notes' => 'Notes',
        ];
        
        // Analyser les changements importants
        foreach ($importantFields as $field => $label) {
            if ($this->isDirty($field)) {
                $oldValue = $this->getOriginal($field);
                $newValue = $this->$field;
                
                $changes[] = $this->formatFieldChange($field, $label, $oldValue, $newValue);
            }
        }
        
        if (empty($changes)) {
            return "Modification du devis {$this->quote_number} ({$clientName}) par {$userName}";
        }
        
        $changesText = implode(', ', $changes);
        return "Modification du devis {$this->quote_number} ({$clientName}) par {$userName} : {$changesText}";
    }



    /**
     * 🆕 FORMATAGE INTELLIGENT DES CHANGEMENTS DE CHAMPS
     * Formate les changements selon le type de champ
     */
    private function formatFieldChange(string $field, string $label, $oldValue, $newValue): string
    {
        switch ($field) {
            case 'status':
                $oldLabel = $this->getStatusLabel($oldValue);
                $newLabel = $this->getStatusLabel($newValue);
                return "{$label} : {$oldLabel} → {$newLabel}";
                
            case 'total_ttc':
                $oldAmount = $this->formatAmount($oldValue ?? 0);
                $newAmount = $this->formatAmount($newValue ?? 0);
                return "{$label} : {$oldAmount} → {$newAmount}";
                
            case 'client_provides_sheets':
                $oldMode = $oldValue ? 'Client fournit' : 'DYM fournit';
                $newMode = $newValue ? 'Client fournit' : 'DYM fournit';
                return "{$label} : {$oldMode} → {$newMode}";
                
            case 'laser_time_seconds':
                $oldTime = $oldValue ? "{$oldValue}s" : 'Non défini';
                $newTime = $newValue ? "{$newValue}s" : 'Non défini';
                return "{$label} : {$oldTime} → {$newTime}";
                
            default:
                return "{$label} modifié";
        }
    }


    /**
     * 🆕 OBTENIR LE LIBELLÉ D'UN STATUT
     * Méthode utilitaire pour les descriptions
     */
    private function getStatusLabel(?string $status): string
    {
        if (!$status) return 'Indéfini';
        
        return match($status) {
            'brouillon' => 'Brouillon',
            'provisoire' => 'Provisoire',
            'en_cours' => 'En cours',
            'en_attente_dxf' => 'En attente DXF',
            'en_attente_temps' => 'En attente analyse',
            'definitif' => 'Définitif',
            'envoye' => 'Envoyé',
            'accepte' => 'Accepté',
            'refuse' => 'Refusé',
            'expire' => 'Expiré',
            'annule' => 'Annulé',
            default => ucfirst($status)
        };
    }


    // Méthode pour générer des descriptions en français
    public function getEventDescription(string $event): string
    {
        switch ($event) {
            case 'created':
                return "Devis {$this->quote_number} créé pour {$this->client->company_name} ({$this->formatAmount($this->total_ttc)})";
            case 'updated':
                return "Devis {$this->quote_number} modifié";
            case 'deleted':
                return "Devis {$this->quote_number} supprimé définitivement";
            default:
                return "Action {$event} sur le devis {$this->quote_number}";
        }
    }


    /**
     * 🆕 MÉTHODE POUR LOGGER DES ACTIONS PERSONNALISÉES
     * Permet de logger des actions métier spécifiques
     */
    public function logCustomActivity(string $action, string $description, array $properties = []): void
    {
        activity('devis')
            ->performedOn($this)
            ->causedBy(auth()->user())
            ->withProperties(array_merge([
                'quote_number' => $this->quote_number,
                'client_name' => $this->client ? ($this->client->company_name ?? $this->client->name) : null,
                'total_ttc' => $this->total_ttc,
                'status' => $this->status,
                'action_type' => $action,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ], $properties))
            ->log($description);
    }

    private function formatAmount($amount): string
    {
        return number_format($amount, 0, ',', ' ') . ' FCFA';
    }
    /****** FIN GESTION DE STRAçABILITES *****/
}