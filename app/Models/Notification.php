<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'notifiable_type',
        'notifiable_id',
        'data',
        'action_url',
        'read_at',
        'acknowledged_at',
        'urgency',
        'expires_at'
    ];

    protected $casts = [
        'data' => 'array',
        'read_at' => 'datetime',
        'acknowledged_at' => 'datetime',
        'expires_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * Relation vers l'utilisateur destinataire
     */
    public function notifiable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'notifiable_id');
    }


        // Dans app/Models/Notification.php
    public function scopeForUser($query, $userId = null)
    {
        $userId = $userId ?? auth()->id();
        
        return $query->where('notifiable_id', $userId)
                    ->where('notifiable_type', 'App\\Models\\User');
    }

    // public function scopeUnread($query)
    // {
    //     return $query->whereNull('read_at');
    // }

    public function scopeRead($query)
    {
        return $query->whereNotNull('read_at');
    }

    /**
     * Scope pour les notifications non lues
     */
    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    /**
     * Scope pour les notifications non traitées
     */
    public function scopeUnacknowledged($query)
    {
        return $query->whereNull('acknowledged_at');
    }

    /**
     * Scope pour les notifications par urgence
     */
    public function scopeByUrgency($query, string $urgency)
    {
        return $query->where('urgency', $urgency);
    }

    /**
     * Scope pour les notifications non expirées
     */
    public function scopeActive($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('expires_at')
              ->orWhere('expires_at', '>', now());
        });
    }

    /**
     * Marquer la notification comme lue
     */
    public function markAsRead(): void
    {
        $this->update(['read_at' => now()]);
    }

    /**
     * Marquer la notification comme traitée
     */
    public function markAsAcknowledged(): void
    {
        $this->update([
            'acknowledged_at' => now(),
            'read_at' => $this->read_at ?? now()
        ]);
    }

    /**
     * Vérifier si la notification est lue
     */
    public function isRead(): bool
    {
        return !is_null($this->read_at);
    }

    /**
     * Vérifier si la notification est traitée
     */
    public function isAcknowledged(): bool
    {
        return !is_null($this->acknowledged_at);
    }

    /**
     * Vérifier si la notification est expirée
     */
    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    /**
     * Obtenir la couleur selon l'urgence
     */
    public function getUrgencyColorAttribute(): string
    {
        return match($this->urgency) {
            'critical' => 'red',
            'urgent' => 'orange',
            'normal' => 'blue',
            default => 'gray'
        };
    }

    /**
     * Obtenir le titre formaté de la notification
     */
    public function getTitleAttribute(): string
    {
        return match($this->type) {
            'new_quote' => 'Nouveau devis créé',
            'quote_status_changed' => 'Statut de devis modifié',
            'quote_needs_approval' => 'Devis en attente d\'approbation',
            'dxf_uploaded' => 'Fichier DXF uploadé',
            'laser_time_ready' => 'Temps laser calculé',
            'quote_expired_soon' => 'Devis expire bientôt',
            default => 'Notification'
        };
    }
}