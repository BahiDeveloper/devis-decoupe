<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Spatie\Activitylog\Models\Activity;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;

/**
 * 🆕 CONTROLLER POUR LA GESTION DES LOGS D'ACTIVITÉ
 * 
 * Affiche et filtre toutes les activités de la plateforme
 * avec des descriptions en français et des filtres avancés
 */
class ActivityLogController extends Controller
{
    /**
     * 🎯 AFFICHAGE PRINCIPAL DES ACTIVITÉS
     * 
     * Liste paginée avec filtres avancés et recherche
     */
    public function index(Request $request): View
    {
        // Construction de la requête avec relations
        $query = Activity::with(['causer', 'subject'])
            ->orderBy('created_at', 'desc');

        // === FILTRES AVANCÉS ===
        
        // 🔍 Filtre par utilisateur
        if ($request->filled('user_id')) {
            $query->where('causer_id', $request->user_id);
        }
        
        // 🔍 Filtre par type de modèle
        if ($request->filled('model_type')) {
            $modelMapping = $this->getModelTypeMapping();
            if (isset($modelMapping[$request->model_type])) {
                $query->where('subject_type', $modelMapping[$request->model_type]);
            }
        }
        
        // 🔍 Filtre par action
        if ($request->filled('event')) {
            $query->where('event', $request->event);
        }
        
        // 🔍 Filtre par nom de log
        if ($request->filled('log_name')) {
            $query->where('log_name', $request->log_name);
        }
        
        // 🔍 Recherche textuelle dans les descriptions
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhereJsonContains('properties->quote_number', $search)
                  ->orWhereJsonContains('properties->client_name', $search);
            });
        }
        
        // 🔍 Filtres de date
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }
        
        // 🔍 Filtre par période prédéfinie
        if ($request->filled('period')) {
            $this->applyPeriodFilter($query, $request->period);
        }

        // === PAGINATION ===
        $activities = $query->paginate(25)->withQueryString();
        
        // === DONNÉES POUR LES FILTRES ===
        $filterData = $this->getFilterData();
        
        // === STATISTIQUES RAPIDES ===
        $stats = $this->getActivityStats();

        return view('activity-logs.index', compact(
            'activities', 
            'filterData', 
            'stats'
        ));
    }

    /**
     * 🎯 DÉTAIL D'UNE ACTIVITÉ SPÉCIFIQUE
     * 
     * Affiche tous les détails d'un log avec propriétés complètes
     */
    public function show(Activity $activity): View
    {
        // Charger les relations
        $activity->load(['causer', 'subject']);
        
        // Décoder et formater les propriétés
        $properties = $this->formatActivityProperties($activity);
        
        // Informations contextuelles
        $context = $this->getActivityContext($activity);
        
        return view('activity-logs.show', compact(
            'activity', 
            'properties', 
            'context'
        ));
    }

    /**
     * 🎯 EXPORT DES ACTIVITÉS
     * 
     * Exporte les activités selon les filtres appliqués
     */
    public function export(Request $request): RedirectResponse
    {
        // Validation
        $validated = $request->validate([
            'format' => 'required|in:excel,csv,pdf',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
        ]);

        try {
            // Construction de la requête avec mêmes filtres que index
            $query = Activity::with(['causer', 'subject'])
                ->orderBy('created_at', 'desc');
            
            // Appliquer les mêmes filtres que dans index()
            $this->applyFiltersToQuery($query, $request);
            
            // Limiter pour éviter les exports trop volumineux
            $activities = $query->limit(10000)->get();
            
            if ($activities->isEmpty()) {
                return back()->with('warning', 'Aucune activité à exporter avec les critères sélectionnés.');
            }
            
            // Génération du fichier selon le format
            $filename = 'activites_' . now()->format('Y-m-d_H-i-s');
            
            switch ($validated['format']) {
                case 'excel':
                    return $this->exportToExcel($activities, $filename);
                case 'csv':
                    return $this->exportToCsv($activities, $filename);
                case 'pdf':
                    return $this->exportToPdf($activities, $filename);
            }
            
        } catch (\Exception $e) {
            logger()->error('Erreur export activités', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);
            
            return back()->with('error', 'Erreur lors de l\'export des activités.');
        }
    }

    /**
     * 🎯 API POUR RÉCUPÉRER LES ACTIVITÉS EN AJAX
     * 
     * Endpoint pour tableaux dynamiques et widgets
     */
    public function api(Request $request): JsonResponse
    {
        $query = Activity::with(['causer:id,name', 'subject'])
            ->orderBy('created_at', 'desc');
            
        // Appliquer filtres
        $this->applyFiltersToQuery($query, $request);
        
        // Pagination pour API
        $perPage = min($request->input('per_page', 15), 100);
        $activities = $query->paginate($perPage);
        
        // Formatage pour JSON
        $formattedActivities = $activities->getCollection()->map(function ($activity) {
            return [
                'id' => $activity->id,
                'description' => $activity->description,
                'event' => $activity->event,
                'model_type' => $this->getDisplayModelType($activity->subject_type),
                'causer_name' => $activity->causer?->name ?? 'Système',
                'created_at' => $activity->created_at->format('d/m/Y H:i:s'),
                'created_at_human' => $activity->created_at->diffForHumans(),
                'properties' => $this->getSafeProperties($activity),
                'url' => route('activity-logs.show', $activity),
            ];
        });
        
        return response()->json([
            'data' => $formattedActivities,
            'pagination' => [
                'current_page' => $activities->currentPage(),
                'last_page' => $activities->lastPage(),
                'per_page' => $activities->perPage(),
                'total' => $activities->total(),
            ]
        ]);
    }

    /**
     * 🎯 NETTOYAGE DES ANCIENS LOGS
     * 
     * Supprime les logs anciens selon la configuration
     */
    public function cleanup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'days' => 'required|integer|min:30|max:730', // Entre 30 jours et 2 ans
            'confirm' => 'required|accepted'
        ]);

        try {
            $cutoffDate = now()->subDays($validated['days']);
            
            $deletedCount = Activity::where('created_at', '<', $cutoffDate)
                ->delete();
            
            // Log de l'action de nettoyage
            activity('administration')
                ->causedBy(auth()->user())
                ->withProperties([
                    'days_kept' => $validated['days'],
                    'deleted_count' => $deletedCount,
                    'cutoff_date' => $cutoffDate->format('Y-m-d H:i:s')
                ])
                ->log("Nettoyage des logs d'activité : {$deletedCount} entrées supprimées (antérieures au {$cutoffDate->format('d/m/Y')})");
            
            return back()->with('success', 
                "Nettoyage effectué : {$deletedCount} entrées supprimées (antérieures au {$cutoffDate->format('d/m/Y')})."
            );
            
        } catch (\Exception $e) {
            logger()->error('Erreur nettoyage logs', [
                'error' => $e->getMessage(),
                'user_id' => auth()->id()
            ]);
            
            return back()->with('error', 'Erreur lors du nettoyage des logs.');
        }
    }

    // === MÉTHODES UTILITAIRES PRIVÉES ===

    /**
     * 🔧 MAPPING DES TYPES DE MODÈLES
     */
    private function getModelTypeMapping(): array
    {
        return [
            'devis' => 'App\Models\Quote',
            'client' => 'App\Models\Client',
            'utilisateur' => 'App\Models\User',
            'ligne_devis' => 'App\Models\QuoteLine',
            'fichier_dxf' => 'App\Models\DxfFile',
            'materiau' => 'App\Models\Material',
        ];
    }

    /**
     * 🔧 AFFICHAGE DU TYPE DE MODÈLE
     */
    private function getDisplayModelType(?string $modelType): string
    {
        $mapping = [
            'App\Models\Quote' => 'Devis',
            'App\Models\Client' => 'Client',
            'App\Models\User' => 'Utilisateur',
            'App\Models\QuoteLine' => 'Ligne de devis',
            'App\Models\DxfFile' => 'Fichier DXF',
            'App\Models\Material' => 'Matériau',
        ];
        
        return $mapping[$modelType] ?? 'Autre';
    }

    /**
     * 🔧 DONNÉES POUR LES FILTRES
     */
    /**
     * 🔧 DONNÉES POUR LES FILTRES - VERSION CORRIGÉE
     * Filtre les événements null avant le mapping
     */
    private function getFilterData(): array
    {
        return Cache::remember('activity_filter_data', 300, function () {
            return [
                'users' => \App\Models\User::select('id', 'name')
                    ->whereHas('activities')
                    ->orderBy('name')
                    ->get(),
                    
                'model_types' => [
                    'devis' => 'Devis',
                    'client' => 'Clients', 
                    'utilisateur' => 'Utilisateurs',
                    'ligne_devis' => 'Lignes de devis',
                    'fichier_dxf' => 'Fichiers DXF',
                ],
                
                // 🆕 CORRECTION : Filtrer les événements null et vides
                'events' => Activity::select('event')
                    ->distinct()
                    ->whereNotNull('event') // ✅ Exclure les null
                    ->where('event', '!=', '') // ✅ Exclure les chaînes vides
                    ->pluck('event')
                    ->map(fn($event) => [
                        'value' => $event,
                        'label' => $this->getEventLabel($event)
                    ]),
                    
                'log_names' => Activity::select('log_name')
                    ->distinct()
                    ->whereNotNull('log_name')
                    ->where('log_name', '!=', '')
                    ->pluck('log_name'),
            ];
        });
    }

    /**
     * 🔧 LIBELLÉ DES ÉVÉNEMENTS
     */
    /**
     * 🔧 LIBELLÉ DES ÉVÉNEMENTS - VERSION CORRIGÉE
     * Gère les cas où $event peut être null
     */
    private function getEventLabel(?string $event): string
    {
        // Gestion du cas null
        if (is_null($event)) {
            return 'Action inconnue';
        }
        
        return match($event) {
            'created' => 'Création',
            'updated' => 'Modification', 
            'deleted' => 'Suppression',
            'restored' => 'Restauration',
            'force_deleted' => 'Suppression définitive',
            default => ucfirst($event)
        };
    }


    /**
     * 🔧 STATISTIQUES RAPIDES
     */
    private function getActivityStats(): array
    {
        return Cache::remember('activity_stats', 300, function () {
            $today = now()->startOfDay();
            $week = now()->subWeek();
            
            return [
                'total' => Activity::count(),
                'today' => Activity::whereDate('created_at', $today)->count(),
                'week' => Activity::where('created_at', '>=', $week)->count(),
                'users_active_today' => Activity::whereDate('created_at', $today)
                    ->distinct('causer_id')
                    ->count('causer_id'),
            ];
        });
    }

    /**
     * 🔧 APPLICATION DES FILTRES DE PÉRIODE
     */
    private function applyPeriodFilter($query, string $period): void
    {
        switch ($period) {
            case 'today':
                $query->whereDate('created_at', now()->toDateString());
                break;
            case 'yesterday':
                $query->whereDate('created_at', now()->subDay()->toDateString());
                break;
            case 'week':
                $query->where('created_at', '>=', now()->subWeek());
                break;
            case 'month':
                $query->where('created_at', '>=', now()->subMonth());
                break;
        }
    }

    /**
     * 🔧 APPLICATION DE TOUS LES FILTRES À UNE REQUÊTE
     */
    private function applyFiltersToQuery($query, Request $request): void
    {
        if ($request->filled('user_id')) {
            $query->where('causer_id', $request->user_id);
        }
        
        if ($request->filled('model_type')) {
            $modelMapping = $this->getModelTypeMapping();
            if (isset($modelMapping[$request->model_type])) {
                $query->where('subject_type', $modelMapping[$request->model_type]);
            }
        }
        
        if ($request->filled('event')) {
            $query->where('event', $request->event);
        }
        
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where('description', 'like', "%{$search}%");
        }
        
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }
        
        if ($request->filled('period')) {
            $this->applyPeriodFilter($query, $request->period);
        }
    }

    /**
     * 🔧 FORMATAGE DES PROPRIÉTÉS D'ACTIVITÉ
     */
    private function formatActivityProperties(Activity $activity): array
    {
        $properties = $activity->properties->toArray();
        $formatted = [];
        
        // Traduction des attributs
        $translations = config('activity-log.attribute_translations', []);
        
        foreach ($properties as $key => $value) {
            $label = $translations[$key] ?? ucfirst(str_replace('_', ' ', $key));
            $formatted[$label] = $this->formatPropertyValue($key, $value);
        }
        
        return $formatted;
    }

    /**
     * 🔧 FORMATAGE D'UNE VALEUR DE PROPRIÉTÉ
     */
    private function formatPropertyValue(string $key, $value): string
    {
        if (is_null($value)) return 'Non défini';
        if (is_bool($value)) return $value ? 'Oui' : 'Non';
        if (is_array($value)) return json_encode($value, JSON_PRETTY_PRINT);
        
        // Formatage spécifique selon le type de champ
        if (str_contains($key, 'amount') || str_contains($key, 'total')) {
            return number_format($value, 0, ',', ' ') . ' FCFA';
        }
        
        if (str_contains($key, '_at')) {
            return Carbon::parse($value)->format('d/m/Y H:i:s');
        }
        
        return (string) $value;
    }

    /**
     * 🔧 CONTEXTE DE L'ACTIVITÉ
     */
    private function getActivityContext(Activity $activity): array
    {
        return [
            'ip_address' => $activity->properties['system_info']['ip_address'] ?? 'Inconnu',
            'user_agent' => $activity->properties['system_info']['user_agent_short'] ?? 'Inconnu',
            'session_id' => $activity->properties['system_info']['session_id'] ?? 'Inconnu',
        ];
    }

    /**
     * 🔧 PROPRIÉTÉS SÛRES POUR L'API
     */
    private function getSafeProperties(Activity $activity): array
    {
        $properties = $activity->properties->toArray();
        
        // Retirer les infos sensibles pour l'API publique
        unset($properties['system_info']['session_id']);
        unset($properties['system_info']['ip_address']);
        
        return $properties;
    }

    // Les méthodes d'export (exportToExcel, exportToCsv, exportToPdf) 
    // seront ajoutées dans un prochain artifact si nécessaire
}