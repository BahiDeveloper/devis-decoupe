<?php

namespace App\Events;

use App\Models\Quote;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class QuoteStatusChanged
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Quote $quote;
    public string $oldStatus;
    public string $newStatus;
    public User $changedBy;

    /**
     * Créer une nouvelle instance d'événement
     */
    public function __construct(Quote $quote, string $oldStatus, string $newStatus, User $changedBy)
    {
        $this->quote = $quote;
        $this->oldStatus = $oldStatus;
        $this->newStatus = $newStatus;
        $this->changedBy = $changedBy;
    }

    /**
     * Déterminer qui doit recevoir les notifications selon le changement de statut
     */
    public function getRecipients(): array
    {
        $recipients = [];
        
        // Si changement par bureau d'étude -> notifier commercial + admins
        if ($this->changedBy->hasRole('bureau-etude')) {
            // Commercial créateur du devis
            if ($this->quote->user_id) {
                $recipients[] = $this->quote->user_id;
            }
            
            // Tous les admins
            $adminIds = User::role('admin')->pluck('id')->toArray();
            $recipients = array_merge($recipients, $adminIds);
        }
        
        // Si changement par admin -> notifier commercial + bureau d'étude
        elseif ($this->changedBy->hasRole('admin')) {
            // Commercial créateur
            if ($this->quote->user_id) {
                $recipients[] = $this->quote->user_id;
            }
            
            // Bureau d'étude
            $bureauEtudeIds = User::role('bureau-etude')->pluck('id')->toArray();
            $recipients = array_merge($recipients, $bureauEtudeIds);
        }
        
        // Si changement par commercial -> notifier bureau d'étude uniquement
        elseif ($this->changedBy->hasRole('commercial')) {
            $bureauEtudeIds = User::role('bureau-etude')->pluck('id')->toArray();
            $recipients = array_merge($recipients, $bureauEtudeIds);
        }

        // Exclure l'utilisateur qui a fait le changement
        $recipients = array_filter($recipients, fn($id) => $id !== $this->changedBy->id);
        
        return array_unique($recipients);
    }

    /**
     * Déterminer l'urgence selon le type de changement
     */
    public function getUrgency(): string
    {
        // Changements critiques
        if (in_array($this->newStatus, ['expire_soon', 'rejected'])) {
            return 'critical';
        }
        
        // Changements urgents
        if (in_array($this->newStatus, ['needs_approval', 'ready_to_send'])) {
            return 'urgent';
        }
        
        // Changements normaux
        return 'normal';
    }
}