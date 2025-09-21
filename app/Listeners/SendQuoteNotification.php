<?php

namespace App\Listeners;

use App\Models\User;
use App\Events\QuoteCreated;
use App\Models\Notification;
use Illuminate\Events\Dispatcher;
use App\Events\QuoteStatusChanged;
use Illuminate\Support\Facades\Log;

class SendQuoteNotification
{
    /**
     * Enregistrer les événements écoutés
     */
    public function subscribe(Dispatcher $events): void
    {
        $events->listen(QuoteCreated::class, [SendQuoteNotification::class, 'handleQuoteCreated']);
        $events->listen(QuoteStatusChanged::class, [SendQuoteNotification::class, 'handleQuoteStatusChanged']);
    }

    /**
     * Gérer l'événement de création de devis
     */
    public function handleQuoteCreated(QuoteCreated $event): void
    {
        $recipients = $event->getRecipients();
        
        foreach ($recipients as $userId) {
            $this->createNotification([
                'type' => 'new_quote',
                'notifiable_id' => $userId,
                'data' => [
                    'quote_id' => $event->quote->id,
                    'quote_number' => $event->quote->quote_number,
                    'client_name' => $event->quote->client->company_name ?? 'Client inconnu',
                    'amount' => $event->quote->total_ttc,
                    'formatted_amount' => number_format($event->quote->total_ttc, 0, ',', ' ') . ' FCFA',
                    'created_by' => $event->createdBy->name,
                    'created_by_role' => $event->createdBy->primary_role,
                    'message' => "Nouveau devis #{$event->quote->quote_number} créé par {$event->createdBy->name}"
                ],
                'action_url' => "/quotes/{$event->quote->id}",
                'urgency' => $event->getUrgency(),
                'expires_at' => $event->getExpiresAt()
            ]);
        }
    }

    /**
     * Gérer l'événement de changement de statut
     */
    public function handleQuoteStatusChanged(QuoteStatusChanged $event): void
    {
        $recipients = $event->getRecipients();
        
        foreach ($recipients as $userId) {
            $this->createNotification([
                'type' => 'quote_status_changed',
                'notifiable_id' => $userId,
                'data' => [
                    'quote_id' => $event->quote->id,
                    'quote_number' => $event->quote->quote_number,
                    'client_name' => $event->quote->client->company_name ?? 'Client inconnu',
                    'old_status' => $event->oldStatus,
                    'new_status' => $event->newStatus,
                    'changed_by' => $event->changedBy->name,
                    'changed_by_role' => $event->changedBy->primary_role,
                    'message' => "Devis #{$event->quote->quote_number} : statut changé de '{$event->oldStatus}' vers '{$event->newStatus}' par {$event->changedBy->name}"
                ],
                'action_url' => "/quotes/{$event->quote->id}",
                'urgency' => $event->getUrgency(),
                'expires_at' => now()->addDays(3) // Expire dans 3 jours
            ]);
        }
    }

    /**
     * Créer une notification en base de données
     */
    private function createNotification(array $data): void
    {
        Notification::create($data);
        
        // Log pour debugging en développement
        if (config('app.debug')) {
            Log::info('Notification créée', [
                'type' => $data['type'],
                'recipient' => $data['notifiable_id'],
                'quote' => $data['data']['quote_number'] ?? 'N/A'
            ]);
        }
    }
}