<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Spatie\Activitylog\Models\Activity;


/**
 * 🆕 PROVIDER POUR CONFIGURATION GLOBALE DE LA TRAÇABILITÉ
 * 
 * Ce provider configure laravel-activitylog pour avoir des descriptions
 * en français et un mapping complet des attributs de tous les modèles
 */
class ActivityLogServiceProvider extends ServiceProvider
{
    /**
     * Enregistrement des services
     */
    public function register(): void
    {
        //
    }

    /**
     * 🎯 CONFIGURATION PRINCIPALE AU DÉMARRAGE
     */
    public function boot(): void
    {
        // 1. Configuration des descriptions en français
        $this->configureActivityDescriptions();
        
        // 2. Mapping des noms d'attributs en français
        $this->configureAttributeMapping();
        
        // 3. Configuration des logs par défaut
        $this->configureDefaultLogging();
    }

    /**
     * 🆕 CONFIGURATION DES DESCRIPTIONS AUTOMATIQUES EN FRANÇAIS
     * 
     * Intercepte la création des logs pour enrichir les descriptions
     * selon le modèle et l'action
     */
    private function configureActivityDescriptions(): void
    {
        // Hook pour enrichir automatiquement les descriptions
        Activity::creating(function (Activity $activity) {
            // Si pas de description personnalisée, en générer une
            if (empty($activity->description) || $activity->description === 'updated' || $activity->description === 'created') {
                $activity->description = $this->generateFrenchDescription($activity);
            }
            
            // Ajouter des propriétés système automatiques
            $properties = $activity->properties->toArray();
            $properties['system_info'] = [
                'timestamp' => now()->format('d/m/Y H:i:s'),
                'ip_address' => request()->ip(),
                'user_agent_short' => $this->getShortUserAgent(request()->userAgent()),
                'session_id' => session()->getId(),
            ];
            
            $activity->properties = $properties;
        });
    }

    /**
     * 🆕 GÉNÉRATION AUTOMATIQUE DE DESCRIPTIONS EN FRANÇAIS
     * 
     * Génère des descriptions par défaut pour tous les modèles
     * si aucune description personnalisée n'est fournie
     */
    private function generateFrenchDescription(Activity $activity): string
    {
        $modelName = $this->getModelDisplayName($activity->subject_type);
        $action = $this->getActionDisplayName($activity->event);
        $user = $activity->causer ? $activity->causer->name : 'Système';
        
        // Description de base
        $description = "{$action} {$modelName}";
        
        // Ajouter des détails selon le modèle
        if ($activity->subject) {
            $details = $this->getModelSpecificDetails($activity->subject, $activity->event);
            if ($details) {
                $description .= " {$details}";
            }
        }
        
        $description .= " par {$user}";
        
        return $description;
    }

    /**
     * 🆕 MAPPING DES NOMS DE MODÈLES EN FRANÇAIS
     */
    private function getModelDisplayName(?string $modelClass): string
    {
        if (!$modelClass) return 'Élément';
        
        $modelMapping = [
            'App\Models\Quote' => 'du devis',
            'App\Models\QuoteLine' => 'de la ligne de devis',
            'App\Models\Client' => 'du client',
            'App\Models\User' => 'de l\'utilisateur',
            'App\Models\Material' => 'du matériau',
            'App\Models\DxfFile' => 'du fichier DXF',
            'App\Models\PreparationFee' => 'des frais de préparation',
            'App\Models\SheetPrice' => 'du prix de feuille',
            'App\Models\CuttingFee' => 'du forfait de découpe',
        ];
        
        return $modelMapping[$modelClass] ?? 'de l\'élément ' . class_basename($modelClass);
    }

    /**
     * 🆕 MAPPING DES ACTIONS EN FRANÇAIS
     */
    private function getActionDisplayName(?string $event): string
    {
        $actionMapping = [
            'created' => 'Création',
            'updated' => 'Modification',
            'deleted' => 'Suppression',
            'restored' => 'Restauration',
            'force_deleted' => 'Suppression définitive',
        ];
        
        return $actionMapping[$event] ?? ucfirst($event ?? 'Action');
    }

    /**
     * 🆕 DÉTAILS SPÉCIFIQUES PAR MODÈLE
     * 
     * Génère des détails pertinents selon le type de modèle
     */
    private function getModelSpecificDetails($model, string $event): ?string
    {
        if (!$model) return null;
        
        switch (get_class($model)) {
            case 'App\Models\Quote':
                $client = $model->client ? ($model->client->company_name ?? $model->client->name) : 'Client inconnu';
                $amount = $model->total_ttc ? number_format($model->total_ttc, 0, ',', ' ') . ' FCFA' : '';
                return "{$model->quote_number} ({$client}" . ($amount ? ", {$amount}" : '') . ")";
                
            case 'App\Models\Client':
                return $model->company_name ?? $model->name ?? "ID:{$model->id}";
                
            case 'App\Models\User':
                return "{$model->name} ({$model->email})";
                
            case 'App\Models\Material':
                return $model->name ?? "ID:{$model->id}";
                
            case 'App\Models\DxfFile':
                return $model->original_name ?? "Fichier ID:{$model->id}";
                
            default:
                return "ID:{$model->id}";
        }
    }

    /**
     * 🆕 CONFIGURATION DU MAPPING DES ATTRIBUTS EN FRANÇAIS
     * 
     * Définit les traductions des noms d'attributs pour tous les modèles
     */
    private function configureAttributeMapping(): void
    {
        // Stocker les traductions dans le config pour utilisation globale
        config(['activity-log.attribute_translations' => [
            // === DEVIS ===
            'quote_number' => 'Numéro de devis',
            'client_id' => 'Client',
            'user_id' => 'Utilisateur',
            'status' => 'Statut',
            'client_provides_sheets' => 'Mode feuilles',
            'preparation_fee_id' => 'Frais de préparation',
            'laser_time_seconds' => 'Temps laser',
            'laser_cost_per_second' => 'Coût laser/seconde',
            'subtotal_sheets' => 'Sous-total feuilles',
            'subtotal_cutting' => 'Sous-total découpe',
            'subtotal_laser' => 'Sous-total laser',
            'preparation_fee_amount' => 'Montant frais préparation',
            'total_ht' => 'Total HT',
            'tva_rate' => 'Taux TVA',
            'tva_amount' => 'Montant TVA',
            'total_ttc' => 'Total TTC',
            'discount_rate' => 'Taux remise',
            'discount_amount' => 'Montant remise',
            'valid_until' => 'Valide jusqu\'au',
            'sent_at' => 'Envoyé le',
            'accepted_at' => 'Accepté le',
            'completed_at' => 'Complété le',
            'notes' => 'Notes',
            'client_notes' => 'Notes client',
            
            // === CLIENT ===
            'name' => 'Nom',
            'company_name' => 'Nom de l\'entreprise',
            'contact_name' => 'Nom du contact',
            'email' => 'Email',
            'phone' => 'Téléphone',
            'address' => 'Adresse',
            'city' => 'Ville',
            'postal_code' => 'Code postal',
            'country' => 'Pays',
            'client_type' => 'Type de client',
            'payment_days' => 'Délai de paiement',
            'discount_rate' => 'Taux de remise',
            'active' => 'Actif',
            
            // === LIGNE DE DEVIS ===
            'material_id' => 'Matériau',
            'thickness_mm' => 'Épaisseur (mm)',
            'quantity' => 'Quantité',
            'line_type' => 'Type de ligne',
            'sheet_unit_price' => 'Prix unitaire feuille',
            'cutting_fee' => 'Forfait découpe',
            'laser_time_per_sheet' => 'Temps laser par feuille',
            'sheet_subtotal' => 'Sous-total feuilles',
            'cutting_subtotal' => 'Sous-total découpe',
            'laser_subtotal' => 'Sous-total laser',
            'line_total' => 'Total ligne',
            'include_sheet_price' => 'Inclure prix feuille',
            'sort_order' => 'Ordre',
            
            // === ATTRIBUTS GÉNÉRIQUES ===
            'created_at' => 'Créé le',
            'updated_at' => 'Modifié le',
            'deleted_at' => 'Supprimé le',
        ]]);
    }

    /**
     * 🆕 CONFIGURATION DES LOGS PAR DÉFAUT
     * 
     * Configure les paramètres généraux de logging
     */
    private function configureDefaultLogging(): void
    {
        // Configuration globale pour tous les modèles qui n'ont pas de configuration spécifique
        config(['activitylog.default_log_name' => 'application']);
        config(['activitylog.default_auth_driver' => 'web']);
        
        // Définir les événements à logger par défaut
        config(['activitylog.default_events' => ['created', 'updated', 'deleted']]);
        
        // Configuration de nettoyage automatique (optionnel)
        config(['activitylog.delete_records_older_than_days' => 365]);
    }

    /**
     * 🆕 UTILITAIRE : USER AGENT COURT
     * 
     * Raccourcit les user agents pour les logs
     */
    private function getShortUserAgent(?string $userAgent): string
    {
        if (!$userAgent) return 'Inconnu';
        
        // Extraire juste le navigateur principal
        if (preg_match('/Chrome\/[\d.]+/', $userAgent)) {
            return 'Chrome';
        } elseif (preg_match('/Firefox\/[\d.]+/', $userAgent)) {
            return 'Firefox';
        } elseif (preg_match('/Safari\/[\d.]+/', $userAgent)) {
            return 'Safari';
        } elseif (preg_match('/Edge\/[\d.]+/', $userAgent)) {
            return 'Edge';
        }
        
        return 'Autre';
    }

    public function getDetailedEventDescription(string $event): string
{
    $user = auth()->user();
    $userName = $user ? $user->name : 'Système';
    $userEmail = $user ? " ({$user->email})" : '';
    $clientName = $this->client ? ($this->client->company_name ?? $this->client->name) : 'Client inconnu';
    $amount = $this->formatAmount($this->total_ttc ?? 0);
    
    switch ($event) {
        case 'created':
            if ($this instanceof \App\Models\Quote) {
                return "Création du devis {$this->quote_number} pour {$clientName} ({$amount}) par {$userName}{$userEmail}";
            }
            return "Création d'un élément par {$userName}{$userEmail}";
            
        case 'updated':
            if ($this instanceof \App\Models\Quote) {
                return "Modification du devis {$this->quote_number} ({$clientName}) par {$userName}{$userEmail}";
            }
            return "Modification d'un élément par {$userName}{$userEmail}";
            
        case 'deleted':
            return "Suppression définitive par {$userName}{$userEmail}";
            
        default:
            return "Action {$event} par {$userName}{$userEmail}";
    }
}
}