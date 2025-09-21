<?php

namespace App\Events;

use App\Models\Quote;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class QuoteCreated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Quote $quote;
    public User $createdBy;

    /**
     * Créer une nouvelle instance d'événement
     */
    public function __construct(Quote $quote, User $createdBy)
    {
        $this->quote = $quote;
        $this->createdBy = $createdBy;
    }

    /**
     * Déterminer qui doit recevoir la notification de création
     */
    public function getRecipients(): array
    {
        // Tous les utilisateurs du bureau d'étude sauf le créateur
        $recipients = User::role('bureau-etude')
            ->where('is_active', true)
            ->where('id', '!=', $this->createdBy->id)
            ->pluck('id')
            ->toArray();

        return $recipients;
    }

    /**
     * Déterminer l'urgence selon le contexte du devis
     */
    public function getUrgency(): string
    {
        // Devis urgent si montant élevé ou client VIP
        if ($this->quote->total_ttc > 1000000) { // Plus de 1M FCFA
            return 'urgent';
        }
        
        // Client VIP ou prioritaire
        if ($this->quote->client && $this->quote->client->is_vip) {
            return 'urgent';
        }
        
        return 'normal';
    }

    /**
     * Calculer la date d'expiration de la notification
     */
    public function getExpiresAt(): ?\Carbon\Carbon
    {
        // Notification expire dans 7 jours si pas traitée
        return now()->addDays(7);
    }
}