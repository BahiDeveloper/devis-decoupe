<?php

namespace App\Policies;

use App\Models\Material;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Policy pour la gestion des autorisations sur les matériaux
 * 
 * Définit qui peut faire quoi avec les matériaux selon les rôles utilisateurs
 * Utilisée automatiquement par Laravel pour les autorisations
 * 
 * Fichier : app/Policies/MaterialPolicy.php
 * 
 * Rôles prévus dans le système :
 * - admin : Accès complet
 * - commercial : Consultation + création/modification
 * - operateur : Consultation uniquement
 * - client : Aucun accès aux matériaux
 */
class MaterialPolicy
{
    /**
     * Détermine si l'utilisateur peut voir la liste des matériaux
     * 
     * @param \App\Models\User $user Utilisateur connecté
     * @return \Illuminate\Auth\Access\Response|bool
     */
    public function viewAny(User $user): bool
    {
        // Tous les utilisateurs authentifiés sauf les clients peuvent voir la liste
        return in_array($user->role, ['admin', 'commercial', 'operateur']);
    }

    /**
     * Détermine si l'utilisateur peut voir un matériau spécifique
     * 
     * @param \App\Models\User $user Utilisateur connecté
     * @param \App\Models\Material $material Matériau à consulter
     * @return \Illuminate\Auth\Access\Response|bool
     */
    public function view(User $user, Material $material): bool
    {
        // Même logique que viewAny - tous sauf clients
        return in_array($user->role, ['admin', 'commercial', 'operateur']);
    }

    /**
     * Détermine si l'utilisateur peut créer un nouveau matériau
     * 
     * @param \App\Models\User $user Utilisateur connecté
     * @return \Illuminate\Auth\Access\Response|bool
     */
    public function create(User $user): bool
    {
        // Seuls les admins et commerciaux peuvent créer des matériaux
        return in_array($user->role, ['admin', 'commercial']);
    }

    /**
     * Détermine si l'utilisateur peut modifier un matériau existant
     * 
     * @param \App\Models\User $user Utilisateur connecté
     * @param \App\Models\Material $material Matériau à modifier
     * @return \Illuminate\Auth\Access\Response|bool
     */
    public function update(User $user, Material $material): Response|bool
    {
        // Les admins peuvent toujours modifier
        if ($user->role === 'admin') {
            return true;
        }

        // Les commerciaux peuvent modifier sauf si le matériau est utilisé dans des devis finalisés
        if ($user->role === 'commercial') {
            // Vérifie si le matériau est utilisé dans des devis acceptés/facturés
            $hasLockedUsage = $material->quoteLines()
                ->whereHas('quote', function ($query) {
                    $query->whereIn('status', ['accepte', 'facture', 'livre']);
                })->exists();

            if ($hasLockedUsage) {
                return Response::deny(
                    'Ce matériau ne peut plus être modifié car il est utilisé dans des devis finalisés.'
                );
            }

            return true;
        }

        // Autres rôles : pas d'autorisation
        return false;
    }

    /**
     * Détermine si l'utilisateur peut supprimer un matériau
     * 
     * @param \App\Models\User $user Utilisateur connecté
     * @param \App\Models\Material $material Matériau à supprimer
     * @return \Illuminate\Auth\Access\Response|bool
     */
    public function delete(User $user, Material $material): Response|bool
    {
        // Seuls les admins peuvent supprimer
        if ($user->role !== 'admin') {
            return Response::deny('Seuls les administrateurs peuvent supprimer des matériaux.');
        }

        // Vérifie si le matériau est utilisé quelque part
        if ($material->quoteLines()->exists()) {
            return Response::deny(
                'Impossible de supprimer ce matériau car il est utilisé dans des devis existants.'
            );
        }

        if ($material->sheetPrices()->exists() || $material->cuttingFees()->exists()) {
            return Response::deny(
                'Impossible de supprimer ce matériau car il a des prix configurés. Désactivez-le plutôt.'
            );
        }

        return true;
    }

    /**
     * Détermine si l'utilisateur peut restaurer un matériau supprimé (soft delete)
     * 
     * @param \App\Models\User $user Utilisateur connecté
     * @param \App\Models\Material $material Matériau supprimé
     * @return \Illuminate\Auth\Access\Response|bool
     */
    public function restore(User $user, Material $material): bool
    {
        // Seuls les admins peuvent restaurer
        return $user->role === 'admin';
    }

    /**
     * Détermine si l'utilisateur peut supprimer définitivement un matériau
     * 
     * @param \App\Models\User $user Utilisateur connecté
     * @param \App\Models\Material $material Matériau à supprimer définitivement
     * @return \Illuminate\Auth\Access\Response|bool
     */
    public function forceDelete(User $user, Material $material): bool
    {
        // Seuls les admins peuvent supprimer définitivement
        // Et uniquement si aucune dépendance n'existe
        return $user->role === 'admin' && 
               !$material->quoteLines()->exists() && 
               !$material->sheetPrices()->exists() && 
               !$material->cuttingFees()->exists();
    }

    /**
     * Détermine si l'utilisateur peut modifier le statut actif/inactif
     * 
     * @param \App\Models\User $user Utilisateur connecté
     * @param \App\Models\Material $material Matériau dont on veut changer le statut
     * @return \Illuminate\Auth\Access\Response|bool
     */
    public function toggleStatus(User $user, Material $material): Response|bool
    {
        // Les admins peuvent toujours changer le statut
        if ($user->role === 'admin') {
            return true;
        }

        // Les commerciaux peuvent activer/désactiver avec restrictions
        if ($user->role === 'commercial') {
            // Si on essaie de désactiver un matériau utilisé dans des devis actifs
            if ($material->active) {
                $hasActiveQuotes = $material->quoteLines()
                    ->whereHas('quote', function ($query) {
                        $query->whereIn('status', ['brouillon', 'provisoire', 'envoye']);
                    })->exists();

                if ($hasActiveQuotes) {
                    return Response::deny(
                        'Impossible de désactiver ce matériau car il est utilisé dans des devis en cours.'
                    );
                }
            }

            return true;
        }

        return false;
    }

    /**
     * Détermine si l'utilisateur peut faire des actions groupées
     * 
     * @param \App\Models\User $user Utilisateur connecté
     * @return bool
     */
    public function bulkActions(User $user): bool
    {
        // Seuls les admins et commerciaux peuvent faire des actions groupées
        return in_array($user->role, ['admin', 'commercial']);
    }

    /**
     * Détermine si l'utilisateur peut exporter les données
     * 
     * @param \App\Models\User $user Utilisateur connecté
     * @return bool
     */
    public function export(User $user): bool
    {
        // Tous les utilisateurs authentifiés sauf clients peuvent exporter
        return in_array($user->role, ['admin', 'commercial', 'operateur']);
    }

    /**
     * Détermine si l'utilisateur peut voir les statistiques d'usage
     * 
     * @param \App\Models\User $user Utilisateur connecté
     * @param \App\Models\Material $material Matériau concerné
     * @return bool
     */
    public function viewStats(User $user, Material $material): bool
    {
        // Tous les utilisateurs internes peuvent voir les stats
        return in_array($user->role, ['admin', 'commercial', 'operateur']);
    }

    /**
     * Détermine si l'utilisateur peut gérer les prix associés au matériau
     * 
     * @param \App\Models\User $user Utilisateur connecté
     * @param \App\Models\Material $material Matériau concerné
     * @return bool
     */
    public function managePricing(User $user, Material $material): bool
    {
        // Seuls les admins et commerciaux peuvent gérer les prix
        return in_array($user->role, ['admin', 'commercial']);
    }

    /**
     * Autorisations pour les endpoints API
     * 
     * @param \App\Models\User $user Utilisateur connecté
     * @param \App\Models\Material $material Matériau concerné
     * @return bool
     */
    public function viewPricingApi(User $user, Material $material): bool
    {
        // Les données de pricing sont accessibles pour créer des devis
        return in_array($user->role, ['admin', 'commercial']);
    }

    /**
     * Détermine si l'utilisateur peut calculer les coûts via API
     * 
     * @param \App\Models\User $user Utilisateur connecté
     * @param \App\Models\Material $material Matériau concerné
     * @return bool
     */
    public function calculateCostApi(User $user, Material $material): bool
    {
        // Calcul de coût autorisé pour créer/modifier des devis
        return in_array($user->role, ['admin', 'commercial']);
    }

    /**
     * Règles d'autorisation par défaut pour les méthodes non définies
     * 
     * Laravel appelle cette méthode si aucune méthode spécifique n'est trouvée
     * 
     * @param \App\Models\User $user Utilisateur connecté
     * @param string $ability Capacité demandée
     * @return bool
     */
    public function before(User $user, string $ability): ?bool
    {
        // Les super-admins ont tous les droits (si ce rôle existe)
        if (isset($user->role) && $user->role === 'super_admin') {
            return true;
        }

        // Ne pas interférer avec les autres vérifications
        return null;
    }
}