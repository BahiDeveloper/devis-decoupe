<?php

namespace App\Observers;

use App\Models\Material;
use App\Models\QuoteHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

/**
 * Observer pour tracer automatiquement toutes les modifications sur les matériaux
 * 
 * Enregistre dans un log d'audit toutes les actions (création, modification, suppression)
 * Utilisé pour la traçabilité et le suivi des changements de tarifs
 * 
 * Fichier : app/Observers/MaterialObserver.php
 * 
 * À enregistrer dans AppServiceProvider :
 * Material::observe(MaterialObserver::class);
 */
class MaterialObserver
{
    /**
     * Événement déclenché avant la création d'un matériau
     * 
     * @param \App\Models\Material $material
     * @return void
     */
    public function creating(Material $material): void
    {
        // Auto-génération du slug si pas fourni
        if (empty($material->slug)) {
            $material->slug = \Illuminate\Support\Str::slug($material->name);
        }

        // Définit l'ordre d'affichage automatiquement
        if (is_null($material->sort_order)) {
            $material->sort_order = Material::max('sort_order') + 1;
        }

        // Log de l'action
        Log::info('Material création initiée', [
            'name' => $material->name,
            'user_id' => Auth::id(),
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent()
        ]);
    }

    /**
     * Événement déclenché après la création d'un matériau
     * 
     * @param \App\Models\Material $material
     * @return void
     */
    public function created(Material $material): void
    {
        // Enregistre l'audit trail de création
        $this->recordAuditTrail($material, 'created', null, $material->toArray(), [
            'message' => "Matériau '{$material->name}' créé avec succès",
            'impact' => 'creation',
            'user_action' => 'create_material'
        ]);

        // Log système
        Log::info('Material créé avec succès', [
            'material_id' => $material->id,
            'name' => $material->name,
            'slug' => $material->slug,
            'active' => $material->active,
            'user_id' => Auth::id()
        ]);
    }

    /**
     * Événement déclenché avant la mise à jour d'un matériau
     * 
     * @param \App\Models\Material $material
     * @return void
     */
    public function updating(Material $material): void
    {
        // Sauvegarde les valeurs originales pour l'audit
        $material->_original_values = $material->getOriginal();

        // Regénère le slug si le nom a changé et que le slug est vide
        if ($material->isDirty('name') && empty($material->slug)) {
            $material->slug = \Illuminate\Support\Str::slug($material->name);
        }

        // Log des changements critiques
        if ($material->isDirty('active')) {
            $statusChange = $material->active ? 'activation' : 'désactivation';
            Log::warning("Material {$statusChange} en cours", [
                'material_id' => $material->id,
                'name' => $material->name,
                'old_status' => $material->getOriginal('active') ? 'actif' : 'inactif',
                'new_status' => $material->active ? 'actif' : 'inactif',
                'user_id' => Auth::id()
            ]);
        }

        // Alerte si changement de nom (impact sur les devis)
        if ($material->isDirty('name')) {
            Log::warning('Material nom modifié - impact possible sur devis', [
                'material_id' => $material->id,
                'old_name' => $material->getOriginal('name'),
                'new_name' => $material->name,
                'quotes_count' => $material->quoteLines()->count(),
                'user_id' => Auth::id()
            ]);
        }
    }

    /**
     * Événement déclenché après la mise à jour d'un matériau
     * 
     * @param \App\Models\Material $material
     * @return void
     */
    public function updated(Material $material): void
    {
        // Récupère les valeurs avant modification
        $originalValues = $material->_original_values ?? [];
        $newValues = $material->toArray();

        // Identifie les champs modifiés
        $changes = [];
        foreach ($newValues as $key => $newValue) {
            $oldValue = $originalValues[$key] ?? null;
            if ($oldValue != $newValue) {
                $changes[$key] = [
                    'old' => $oldValue,
                    'new' => $newValue
                ];
            }
        }

        if (!empty($changes)) {
            // Enregistre l'audit trail de modification
            $this->recordAuditTrail($material, 'updated', $originalValues, $newValues, [
                'message' => "Matériau '{$material->name}' modifié",
                'changes' => $changes,
                'impact' => $this->determineUpdateImpact($changes, $material),
                'user_action' => 'update_material'
            ]);

            // Log détaillé des modifications
            Log::info('Material mis à jour', [
                'material_id' => $material->id,
                'name' => $material->name,
                'changes' => $changes,
                'user_id' => Auth::id(),
                'affected_quotes' => $material->quoteLines()->count()
            ]);
        }

        // Nettoyage de la propriété temporaire
        unset($material->_original_values);
    }

    /**
     * Événement déclenché avant la suppression d'un matériau
     * 
     * @param \App\Models\Material $material
     * @return void
     */
    public function deleting(Material $material): void
    {
        // Sauvegarde les données avant suppression
        $material->_deletion_data = [
            'original_data' => $material->toArray(),
            'related_quotes' => $material->quoteLines()->count(),
            'related_sheet_prices' => $material->sheetPrices()->count(),
            'related_cutting_fees' => $material->cuttingFees()->count(),
        ];

        // Log d'alerte pour suppression
        Log::warning('Material suppression initiée', [
            'material_id' => $material->id,
            'name' => $material->name,
            'has_dependencies' => $material->quoteLines()->exists(),
            'user_id' => Auth::id(),
            'deletion_data' => $material->_deletion_data
        ]);
    }

    /**
     * Événement déclenché après la suppression d'un matériau
     * 
     * @param \App\Models\Material $material
     * @return void
     */
    public function deleted(Material $material): void
    {
        $deletionData = $material->_deletion_data ?? [];

        // Enregistre l'audit trail de suppression
        $this->recordAuditTrail($material, 'deleted', $deletionData['original_data'] ?? [], null, [
            'message' => "Matériau '{$material->name}' supprimé définitivement",
            'impact' => 'deletion',
            'user_action' => 'delete_material',
            'related_data' => [
                'quotes_count' => $deletionData['related_quotes'] ?? 0,
                'sheet_prices_count' => $deletionData['related_sheet_prices'] ?? 0,
                'cutting_fees_count' => $deletionData['related_cutting_fees'] ?? 0,
            ]
        ]);

        // Log critique pour suppression
        Log::critical('Material supprimé définitivement', [
            'material_id' => $material->id,
            'name' => $material->name,
            'deletion_data' => $deletionData,
            'user_id' => Auth::id(),
            'timestamp' => now()->toISOString()
        ]);
    }

    /**
     * Événement déclenché lors de la restauration (soft delete)
     * 
     * @param \App\Models\Material $material
     * @return void
     */
    public function restored(Material $material): void
    {
        // Enregistre l'audit trail de restauration
        $this->recordAuditTrail($material, 'restored', null, $material->toArray(), [
            'message' => "Matériau '{$material->name}' restauré",
            'impact' => 'restoration',
            'user_action' => 'restore_material'
        ]);

        Log::info('Material restauré', [
            'material_id' => $material->id,
            'name' => $material->name,
            'user_id' => Auth::id()
        ]);
    }

    /**
     * Enregistre une entrée dans l'audit trail
     * 
     * @param \App\Models\Material $material
     * @param string $action
     * @param array|null $oldValues
     * @param array|null $newValues
     * @param array $metadata
     * @return void
     */
    private function recordAuditTrail(Material $material, string $action, ?array $oldValues, ?array $newValues, array $metadata = []): void
    {
        try {
            // Prépare les données d'audit
            $auditData = [
                'model_type' => Material::class,
                'model_id' => $material->id,
                'action' => $action,
                'old_values' => $oldValues ? json_encode($oldValues) : null,
                'new_values' => $newValues ? json_encode($newValues) : null,
                'user_id' => Auth::id(),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'metadata' => json_encode(array_merge($metadata, [
                    'material_name' => $material->name,
                    'timestamp' => now()->toISOString(),
                    'session_id' => session()->getId()
                ])),
                'created_at' => now(),
                'updated_at' => now()
            ];

            // Insère directement en base (plus performant pour l'audit)
            DB::table('audit_logs')->insert($auditData);

            // Alternative : utiliser un model AuditLog si existant
            // AuditLog::create($auditData);

        } catch (\Exception $e) {
            // Ne pas faire échouer l'opération principale si l'audit échoue
            Log::error('Erreur lors de l\'enregistrement de l\'audit trail', [
                'material_id' => $material->id,
                'action' => $action,
                'error' => $e->getMessage(),
                'user_id' => Auth::id()
            ]);
        }
    }

    /**
     * Détermine l'impact d'une modification selon les champs changés
     * 
     * @param array $changes
     * @param \App\Models\Material $material
     * @return string
     */
    private function determineUpdateImpact(array $changes, Material $material): string
    {
        // Impact critique : changements affectant les devis existants
        if (isset($changes['name']) || isset($changes['active'])) {
            $quotesCount = $material->quoteLines()->count();
            if ($quotesCount > 0) {
                return "critical - {$quotesCount} devis affectés";
            }
            return 'high - changement de statut/nom';
        }

        // Impact moyen : changements visuels/organisationnels
        if (isset($changes['description']) || isset($changes['color_code']) || isset($changes['sort_order'])) {
            return 'medium - changement d\'affichage';
        }

        // Impact faible : changements techniques
        if (isset($changes['slug'])) {
            return 'low - changement technique';
        }

        return 'low - modification mineure';
    }

    /**
     * Nettoyage des logs d'audit anciens (à appeler via une commande Artisan)
     * 
     * @param int $daysToKeep Nombre de jours à conserver
     * @return int Nombre d'entrées supprimées
     */
    public static function cleanupOldAuditLogs(int $daysToKeep = 365): int
    {
        $cutoffDate = now()->subDays($daysToKeep);
        
        $deletedCount = DB::table('audit_logs')
            ->where('model_type', Material::class)
            ->where('created_at', '<', $cutoffDate)
            ->delete();

        Log::info('Nettoyage audit logs matériaux', [
            'deleted_count' => $deletedCount,
            'cutoff_date' => $cutoffDate->toISOString(),
            'days_kept' => $daysToKeep
        ]);

        return $deletedCount;
    }
}