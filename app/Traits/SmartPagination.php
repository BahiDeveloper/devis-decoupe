<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
/**
 * Trait SmartPagination
 * 
 * Ce trait implémente une stratégie de pagination intelligente qui choisit automatiquement
 * entre le rendu côté client (pour les petits datasets) et côté serveur (pour les gros datasets).
 * 
 * Principe :
 * - Si le nombre total d'enregistrements <= seuil : charge tout côté client pour une UX fluide
 * - Si le nombre total d'enregistrements > seuil : utilise la pagination serveur pour les performances
 * 
 * Usage dans un contrôleur :
 * ```php
 * use App\Http\Traits\SmartPagination;
 * 
 * class MaterialController extends Controller {
 *     use SmartPagination;
 *     
 *     public function index(Request $request) {
 *         $query = Material::query()->withCount(['relations']);
 *         $result = $this->getSmartPagination($query, $request);
 *         return view('materials.index', $result);
 *     }
 * }
 * ```
 */
trait SmartPagination
{
    /**
     * Seuil par défaut pour basculer entre client-side et server-side
     * En dessous de ce nombre : tout côté client
     * Au-dessus : pagination serveur
     */
    protected int $defaultThreshold = 500;

    /**
     * Nombre d'éléments par page pour la pagination serveur
     */
    protected int $defaultPerPage = 15;

    /**
     * Détermine intelligemment la stratégie de pagination et retourne les données appropriées
     * 
     * @param Builder $query La query Eloquent à paginer
     * @param Request|null $request La requête HTTP (pour les paramètres de pagination/filtres)
     * @param int|null $threshold Seuil personnalisé (optionnel)
     * @param int|null $perPage Nombre d'éléments par page pour le mode serveur (optionnel)
     * @return array Tableau contenant la stratégie, les données et les métadonnées
     */
    public function getSmartPagination(
        Builder $query, 
        ?Request $request = null, 
        ?int $threshold = null, 
        ?int $perPage = null
    ): array {
        // Utiliser les valeurs par défaut si non spécifiées
        $threshold = $threshold ?? $this->defaultThreshold;
        $perPage = $perPage ?? $this->defaultPerPage;
        $request = $request ?? request();

        // ÉTAPE 1: Compter le nombre total d'enregistrements
        // On fait ça AVANT d'appliquer les filtres pour avoir le vrai volume de données
        $totalCount = $this->getTotalCount($query);

        // ÉTAPE 2: Décision intelligente basée sur le volume
        $strategy = $this->determineStrategy($totalCount, $threshold, $request);

        // ÉTAPE 3: Appliquer les filtres serveur si nécessaire
        // Note: En mode client, on enverra toutes les données et les filtres se feront en JS
        if ($strategy === 'server') {
            $query = $this->applyServerFilters($query, $request);
        }

        // ÉTAPE 4: Récupérer les données selon la stratégie choisie
        $data = $this->getData($query, $strategy, $perPage);

        // ÉTAPE 5: Préparer les métadonnées pour la vue
        $metadata = $this->prepareMetadata($strategy, $totalCount, $data, $threshold);

        return [
            // Stratégie utilisée ('client' ou 'server')
            'loadStrategy' => $strategy,
            
            // Les données à afficher (Collection ou LengthAwarePaginator)
            'materials' => $data, // Nom générique, à adapter selon le modèle
            
            // Métadonnées utiles pour la vue et le JavaScript
            'meta' => $metadata,
            
            // Informations de debug (à retirer en production si besoin)
            'debug' => [
                'total_count' => $totalCount,
                'threshold_used' => $threshold,
                'strategy_reason' => $this->getStrategyReason($totalCount, $threshold, $request)
            ]
        ];
    }

    /**
     * Compte le total d'enregistrements sans les filtres de recherche
     * (Mais avec les filtres de base comme les soft deletes)
     */
    protected function getTotalCount(Builder $query): int
    {
        // Clone la query pour ne pas modifier l'originale
        $countQuery = clone $query;
        
        // Retirer les ordres pour optimiser le count
        $countQuery->getQuery()->orders = null;
        
        // Retirer les select spécifiques pour optimiser
        $countQuery->getQuery()->columns = null;
        
        return $countQuery->count();
    }

    /**
     * Détermine la stratégie à utiliser basée sur plusieurs critères
     */
    protected function determineStrategy(int $totalCount, int $threshold, Request $request): string
    {
        // RÈGLE 1: Si l'utilisateur force un mode via paramètre (utile pour les tests)
        if ($request->has('force_strategy')) {
            $forced = $request->get('force_strategy');
            if (in_array($forced, ['client', 'server'])) {
                return $forced;
            }
        }

        // RÈGLE 2: Si c'est une requête AJAX pour la pagination, toujours serveur
        // (Évite de renvoyer toutes les données à chaque requête de pagination)
        if ($request->wantsJson() && $request->has('page')) {
            return 'server';
        }

        // RÈGLE 3: Décision basée sur le volume de données
        return $totalCount <= $threshold ? 'client' : 'server';
    }

    /**
     * Applique les filtres côté serveur (recherche, tri, filtres métier)
     * En mode client, cette méthode n'est pas appelée car tout se fait en JS
     */
    protected function applyServerFilters(Builder $query, Request $request): Builder
    {
        // Filtre de recherche globale
        if ($request->filled('search')) {
            $search = $request->get('search');
            // Note: Cette méthode doit être définie dans le modèle ou le contrôleur
            // Exemple: $query->search($search);
            
            // Implémentation générique si pas de méthode search() personnalisée
            if (method_exists($query->getModel(), 'scopeSearch')) {
                $query->search($search);
            }
        }

        // Filtre de statut actif/inactif
        if ($request->filled('active')) {
            $activeFilter = $request->get('active');
            if ($activeFilter === 'true') {
                // Utilise le scope si disponible, sinon filtre direct
                if (method_exists($query->getModel(), 'scopeActive')) {
                    $query->active();
                } else {
                    $query->where('active', true);
                }
            } elseif ($activeFilter === 'false') {
                $query->where('active', false);
            }
        }

        // Tri
        $sortBy = $request->get('sort_by', 'name'); // Par défaut par nom
        $sortDirection = $request->get('sort_direction', 'asc');
        
        // Vérifier que le champ de tri est autorisé (sécurité)
        $allowedSorts = ['name', 'created_at', 'updated_at', 'active'];
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortDirection);
        } else {
            // Tri par défaut si le champ demandé n'est pas autorisé
            if (method_exists($query->getModel(), 'scopeOrdered')) {
                $query->ordered();
            } else {
                $query->orderBy('name', 'asc');
            }
        }

        return $query;
    }

    /**
     * Récupère les données selon la stratégie choisie
     */
    protected function getData(Builder $query, string $strategy, int $perPage)
    {
        if ($strategy === 'client') {
            // Mode client: récupérer TOUTES les données
            // Les filtres et la pagination se feront côté JavaScript
            return $query->get();
        } else {
            // Mode serveur: pagination classique Laravel
            // Conserve les paramètres de requête pour les liens de pagination
            return $query->paginate($perPage)->withQueryString();
        }
    }

    /**
     * Prépare les métadonnées utiles pour la vue et le JavaScript
     */
    protected function prepareMetadata(string $strategy, int $totalCount, $data, int $threshold): array
    {
        $metadata = [
            'strategy' => $strategy,
            'total_count' => $totalCount,
            'threshold' => $threshold,
            'is_client_side' => $strategy === 'client',
            'is_server_side' => $strategy === 'server',
        ];

        if ($strategy === 'client') {
            // En mode client, on a toutes les données
            $metadata['current_count'] = $data->count();
            $metadata['has_pagination'] = false;
        } else {
            // En mode serveur, on a des infos de pagination
            $metadata['current_count'] = $data->count();
            $metadata['has_pagination'] = $data->hasPages();
            $metadata['current_page'] = $data->currentPage();
            $metadata['total_pages'] = $data->lastPage();
            $metadata['per_page'] = $data->perPage();
        }

        return $metadata;
    }

    /**
     * Retourne une explication lisible de pourquoi cette stratégie a été choisie
     * Utile pour le debug et la compréhension
     */
    protected function getStrategyReason(int $totalCount, int $threshold, Request $request): string
    {
        if ($request->has('force_strategy')) {
            return "Stratégie forcée via paramètre: " . $request->get('force_strategy');
        }

        if ($request->wantsJson() && $request->has('page')) {
            return "Requête AJAX de pagination détectée";
        }

        if ($totalCount <= $threshold) {
            return "Dataset petit ({$totalCount} ≤ {$threshold}) → Mode client pour UX fluide";
        } else {
            return "Dataset volumineux ({$totalCount} > {$threshold}) → Mode serveur pour performance";
        }
    }

    /**
     * Méthode utilitaire pour forcer le mode client
     * Utile dans certains cas spécifiques ou pour les tests
     */
    public function forceClientMode(Builder $query): array
    {
        return [
            'loadStrategy' => 'client',
            'materials' => $query->get(),
            'meta' => [
                'strategy' => 'client',
                'is_client_side' => true,
                'is_server_side' => false,
                'forced' => true
            ]
        ];
    }

    /**
     * Méthode utilitaire pour forcer le mode serveur
     * Utile dans certains cas spécifiques ou pour les tests
     */
    public function forceServerMode(Builder $query, int $perPage = 15): array
    {
        return [
            'loadStrategy' => 'server',
            'materials' => $query->paginate($perPage)->withQueryString(),
            'meta' => [
                'strategy' => 'server',
                'is_client_side' => false,
                'is_server_side' => true,
                'forced' => true
            ]
        ];
    }

    /**
     * Configure le seuil par défaut
     * Peut être appelé dans le constructeur du contrôleur pour personnaliser
     */
    public function setDefaultThreshold(int $threshold): self
    {
        $this->defaultThreshold = $threshold;
        return $this;
    }

    /**
     * Configure le nombre d'éléments par page par défaut
     */
    public function setDefaultPerPage(int $perPage): self
    {
        $this->defaultPerPage = $perPage;
        return $this;
    }
}
