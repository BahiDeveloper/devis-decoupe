<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class PermissionController extends Controller
{
    /**
     * Afficher la liste des permissions
     */
    public function index(Request $request): View|JsonResponse
    {
        // Requête de base avec les rôles et utilisateurs liés
        $query = Permission::with(['roles', 'users'])
            ->withCount(['roles', 'users']);

        // Filtrage par recherche
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Filtrage par guard
        if ($request->filled('guard_name')) {
            $query->where('guard_name', $request->guard_name);
        }

        // Filtrage par usage
        if ($request->filled('usage')) {
            switch ($request->usage) {
                case 'unused':
                    $query->having('roles_count', '=', 0)
                          ->having('users_count', '=', 0);
                    break;
                case 'roles_only':
                    $query->having('roles_count', '>', 0)
                          ->having('users_count', '=', 0);
                    break;
                case 'users_only':
                    $query->having('roles_count', '=', 0)
                          ->having('users_count', '>', 0);
                    break;
                case 'both':
                    $query->having('roles_count', '>', 0)
                          ->having('users_count', '>', 0);
                    break;
            }
        }

        // Tri
        $sortField = $request->get('sort', 'name');
        $sortDirection = $request->get('direction', 'asc');
        
        $allowedSortFields = ['name', 'guard_name', 'roles_count', 'users_count', 'created_at'];
        if (in_array($sortField, $allowedSortFields)) {
            $query->orderBy($sortField, $sortDirection);
        }

        // Pagination
        $perPage = $request->get('per_page', 20);
        $permissions = $query->paginate($perPage);

        // Statistiques
        $stats = $this->calculateStats();

        // Guards disponibles
        $guards = collect(config('auth.guards'))->keys()->toArray();

        // Si requête AJAX, retourner JSON
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'permissions' => $permissions,
                'stats' => $stats,
                'guards' => $guards
            ]);
        }

        return view('permissions.index', compact('permissions', 'stats', 'guards'));
    }

    /**
     * Synchroniser les permissions depuis le code/config
     */
    public function syncPermissions(Request $request): JsonResponse
    {
        try {
            $synced = 0;
            $created = 0;

            // Récupérer les permissions depuis un fichier de configuration
            $configPermissions = config('permissions.list', []);

            if (empty($configPermissions)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Aucune permission trouvée dans la configuration.'
                ], 400);
            }

            DB::beginTransaction();

            foreach ($configPermissions as $permissionData) {
                $permission = Permission::firstOrCreate(
                    [
                        'name' => $permissionData['name'],
                        'guard_name' => $permissionData['guard_name'] ?? 'web'
                    ],
                    [
                        'description' => $permissionData['description'] ?? '',
                        'category' => $permissionData['category'] ?? 'general'
                    ]
                );

                if ($permission->wasRecentlyCreated) {
                    $created++;
                } else {
                    // Mettre à jour la description si elle a changé
                    if ($permission->description !== ($permissionData['description'] ?? '')) {
                        $permission->update([
                            'description' => $permissionData['description'] ?? '',
                            'category' => $permissionData['category'] ?? $permission->category
                        ]);
                        $synced++;
                    }
                }
            }

            DB::commit();

            // Vider le cache des permissions
            Cache::forget('spatie.permission.cache');

            return response()->json([
                'success' => true,
                'message' => "Synchronisation terminée : {$created} permission(s) créée(s), {$synced} permission(s) mise(s) à jour.",
                'stats' => [
                    'created' => $created,
                    'updated' => $synced,
                    'total' => count($configPermissions)
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la synchronisation des permissions.',
                'error' => config('app.debug') ? $e->getMessage() : 'Une erreur interne s\'est produite.'
            ], 500);
        }
    }

    /**
     * Calculer les statistiques
     */
    private function calculateStats(): array
    {
        $totalPermissions = Permission::count();
        $webPermissions = Permission::where('guard_name', 'web')->count();
        $apiPermissions = Permission::where('guard_name', 'api')->count();
        
        $unusedPermissions = Permission::whereDoesntHave('roles')
            ->whereDoesntHave('users')
            ->count();
        
        $rolesOnlyPermissions = Permission::whereHas('roles')
            ->whereDoesntHave('users')
            ->count();
        
        $usersOnlyPermissions = Permission::whereDoesntHave('roles')
            ->whereHas('users')
            ->count();

        // Permission la plus utilisée
        $mostUsedPermission = Permission::withCount(['roles', 'users'])
            ->get()
            ->sortByDesc(function ($permission) {
                return $permission->roles_count + $permission->users_count;
            })
            ->first();

        // Catégories
        $categories = Permission::select('category')
            ->distinct()
            ->whereNotNull('category')
            ->pluck('category')
            ->filter()
            ->count();

        return [
            'total_permissions' => $totalPermissions,
            'web_permissions' => $webPermissions,
            'api_permissions' => $apiPermissions,
            'unused_permissions' => $unusedPermissions,
            'roles_only_permissions' => $rolesOnlyPermissions,
            'users_only_permissions' => $usersOnlyPermissions,
            'categories_count' => $categories,
            'most_used_permission' => $mostUsedPermission ? [
                'name' => $mostUsedPermission->name,
                'total_usage' => $mostUsedPermission->roles_count + $mostUsedPermission->users_count,
                'roles_count' => $mostUsedPermission->roles_count,
                'users_count' => $mostUsedPermission->users_count
            ] : null
        ];
    }

    /**
     * Formater une permission pour la réponse
     */
    private function formatPermissionForResponse(Permission $permission): array
    {
        $permission->loadCount(['roles', 'users']);

        return [
            'id' => $permission->id,
            'name' => $permission->name,
            'guard_name' => $permission->guard_name,
            'description' => $permission->description,
            'category' => $permission->category,
            'roles_count' => $permission->roles_count,
            'users_count' => $permission->users_count,
            'total_usage' => $permission->roles_count + $permission->users_count,
            'created_at' => $permission->created_at->toISOString(),
            'updated_at' => $permission->updated_at->toISOString(),
            'is_system_permission' => $this->isSystemPermission($permission->name),
            'can_edit' => !$this->isSystemPermission($permission->name),
            'can_delete' => !$this->isSystemPermission($permission->name) && 
                           ($permission->roles_count + $permission->users_count) === 0
        ];
    }

    /**
     * Vérifier si une permission est une permission système
     */
    private function isSystemPermission(string $permissionName): bool
    {
        $systemPermissions = [
            'access admin',
            'manage users',
            'manage roles',
            'manage permissions',
            'view system logs'
        ];

        return in_array($permissionName, $systemPermissions);
    }
}