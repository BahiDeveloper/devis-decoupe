<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Validator;

class ManagePermissionController extends Controller
{
    /**
     * Affichage de la page de gestion des permissions
     * Cette page permet de gérer les permissions pour les rôles et les utilisateurs
     */
    public function index(): View
    {
        // Récupérer tous les rôles avec le nombre d'utilisateurs et de permissions
        // Spatie permet de charger facilement les relations
        $user = User::where('email', 'superadmin@dym.ci')->first();
        // $roles2 = $user->assignRole('super-admin');
      
        $roles = Role::withCount(['users', 'permissions'])
            ->orderBy('name')
            ->get();

        // Récupérer tous les utilisateurs avec leurs rôles et permissions
        // On charge les relations pour éviter les requêtes N+1
        $users = User::with(['roles', 'permissions'])
            ->orderBy('name')
            ->get();

        // Récupérer toutes les permissions groupées par catégorie si nécessaire
        // Spatie stocke les permissions dans une table unique
        $permissions = Permission::orderBy('name')->get();

        // Grouper les permissions par préfixe pour une meilleure organisation
        $groupedPermissions = $this->groupPermissionsByPrefix($permissions);
        // Statistiques
        $stats = [
            'total_permissions' => Permission::count(),
            'total_roles' => Role::count(),
            'total_users' => User::count(),
        ];

        return view('permissions.manage', compact('roles', 'users', 'permissions', 'groupedPermissions', 'stats'));
    }

    /**
     * Attribuer ou retirer des permissions à un rôle
     * Utilise la méthode syncPermissions() de Spatie pour synchroniser les permissions
     */
    public function assignPermissionsToRole(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'role_id' => 'required|exists:roles,id',
            'permissions' => 'array', // Peut être vide pour retirer toutes les permissions
            'permissions.*' => 'exists:permissions,id'
        ], [
            'role_id.required' => 'Le rôle est obligatoire.',
            'role_id.exists' => 'Le rôle sélectionné n\'existe pas.',
            'permissions.array' => 'Les permissions doivent être un tableau.',
            'permissions.*.exists' => 'Une ou plusieurs permissions sélectionnées n\'existent pas.'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Erreurs de validation',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            // Récupérer le rôle avec Spatie
            // $role = Role::findById($request->role_id);
            $role = Role::find($request->role_id);

            // Vérifier si c'est un rôle système protégé
            if (in_array($role->name, ['super-admin', 'admin']) && !auth()->user()->hasRole('super-admin')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Vous n\'avez pas les permissions pour modifier ce rôle système.'
                ], 403);
            }

            // Récupérer les permissions sélectionnées
            $permissionIds = $request->permissions ?? [];
            
            if (!empty($permissionIds)) {
                // Récupérer les objets Permission avec Spatie
                $permissions = Permission::whereIn('id', $permissionIds)->get();
                
                // Synchroniser les permissions avec le rôle
                // syncPermissions() supprime les anciennes et ajoute les nouvelles
                $role->syncPermissions($permissions);
            } else {
                // Si aucune permission sélectionnée, retirer toutes les permissions
                $role->syncPermissions([]);
            }

            DB::commit();

            // Recharger le rôle avec ses nouvelles permissions
            $role->load('permissions');

            return response()->json([
                'success' => true,
                'message' => 'Permissions du rôle mises à jour avec succès !',
                'role' => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'permissions_count' => $role->permissions->count(),
                    'permissions' => $role->permissions->map(function ($permission) {
                        return [
                            'id' => $permission->id,
                            'name' => $permission->name,
                            'description' => $permission->description ?? ''
                        ];
                    })
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour des permissions.',
                'error' => config('app.debug') ? $e->getMessage() : 'Une erreur interne s\'est produite.'
            ], 500);
        }
    }

    /**
     * Attribuer ou retirer des permissions directes à un utilisateur
     * Avec Spatie, un utilisateur peut avoir des permissions via ses rôles ET des permissions directes
     */
    public function assignPermissionsToUser(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id',
            'permissions' => 'array', // Peut être vide pour retirer toutes les permissions directes
            'permissions.*' => 'exists:permissions,id'
        ], [
            'user_id.required' => 'L\'utilisateur est obligatoire.',
            'user_id.exists' => 'L\'utilisateur sélectionné n\'existe pas.',
            'permissions.array' => 'Les permissions doivent être un tableau.',
            'permissions.*.exists' => 'Une ou plusieurs permissions sélectionnées n\'existent pas.'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Erreurs de validation',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            // Récupérer l'utilisateur
            $user = User::findOrFail($request->user_id);

            // Vérifier si l'utilisateur actuel peut modifier les permissions de cet utilisateur
            if ($user->hasRole('super-admin') && !auth()->user()->hasRole('super-admin')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Vous ne pouvez pas modifier les permissions d\'un super-administrateur.'
                ], 403);
            }

            // Récupérer les permissions sélectionnées
            $permissionIds = $request->permissions ?? [];
            
            if (!empty($permissionIds)) {
                // Récupérer les objets Permission avec Spatie
                $permissions = Permission::whereIn('id', $permissionIds)->get();
                
                // Synchroniser les permissions DIRECTES de l'utilisateur
                // Cela n'affecte pas les permissions héritées des rôles
                $user->syncPermissions($permissions);
            } else {
                // Si aucune permission sélectionnée, retirer toutes les permissions directes
                $user->syncPermissions([]);
            }

            DB::commit();

            // Recharger l'utilisateur avec ses relations
            $user->load(['permissions', 'roles.permissions']);

            // Calculer les permissions totales (rôles + directes)
            $allPermissions = $user->getAllPermissions();
            $directPermissions = $user->getDirectPermissions();
            $rolePermissions = $user->getPermissionsViaRoles();

            return response()->json([
                'success' => true,
                'message' => 'Permissions de l\'utilisateur mises à jour avec succès !',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'total_permissions_count' => $allPermissions->count(),
                    'direct_permissions_count' => $directPermissions->count(),
                    'role_permissions_count' => $rolePermissions->count(),
                    'direct_permissions' => $directPermissions->map(function ($permission) {
                        return [
                            'id' => $permission->id,
                            'name' => $permission->name,
                            'description' => $permission->description ?? ''
                        ];
                    }),
                    'role_permissions' => $rolePermissions->map(function ($permission) {
                        return [
                            'id' => $permission->id,
                            'name' => $permission->name,
                            'description' => $permission->description ?? '',
                            'via_role' => true
                        ];
                    }),
                    'roles' => $user->roles->map(function ($role) {
                        return [
                            'id' => $role->id,
                            'name' => $role->name
                        ];
                    })
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour des permissions.',
                'error' => config('app.debug') ? $e->getMessage() : 'Une erreur interne s\'est produite.'
            ], 500);
        }
    }

    /**
     * Récupérer les permissions d'un rôle spécifique
     * Utilisé pour pré-remplir les checkboxes lors de l'édition
     */
    public function getRolePermissions(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'role_id' => 'required|exists:roles,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Récupérer le rôle avec ses permissions via Spatie
            $role = Role::with('permissions')->findOrFail($request->role_id);
            // dd($role);
            return response()->json([
                'success' => true,
                'role' => [
                    'id' => $role->id,
                    'name' => $role->name,
                    'description' => $role->description ?? '',
                    'permissions' => $role->permissions->map(function ($permission) {
                        return [
                            'id' => $permission->id,
                            'name' => $permission->name,
                            'description' => $permission->description ?? ''
                        ];
                    })
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des permissions.',
                'error' => config('app.debug') ? $e->getMessage() : 'Une erreur interne s\'est produite.'
            ], 500);
        }
    }

    /**
     * Récupérer les permissions d'un utilisateur spécifique
     * Retourne les permissions directes ET celles héritées des rôles
     */
    public function getUserPermissions(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|exists:users,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Récupérer l'utilisateur avec toutes ses relations
            $user = User::with(['permissions', 'roles.permissions'])->findOrFail($request->user_id);

            // Avec Spatie, on peut distinguer les différents types de permissions
            $allPermissions = $user->getAllPermissions(); // Toutes les permissions (rôles + directes)
            $directPermissions = $user->getDirectPermissions(); // Permissions directes uniquement
            $rolePermissions = $user->getPermissionsViaRoles(); // Permissions via les rôles

            return response()->json([
                'success' => true,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'roles' => $user->roles->map(function ($role) {
                        return [
                            'id' => $role->id,
                            'name' => $role->name
                        ];
                    }),
                    // Permissions directement assignées à l'utilisateur
                    'direct_permissions' => $directPermissions->map(function ($permission) {
                        return [
                            'id' => $permission->id,
                            'name' => $permission->name,
                            'description' => $permission->description ?? '',
                            'type' => 'direct'
                        ];
                    }),
                    // Permissions héritées des rôles
                    'role_permissions' => $rolePermissions->map(function ($permission) {
                        return [
                            'id' => $permission->id,
                            'name' => $permission->name,
                            'description' => $permission->description ?? '',
                            'type' => 'role'
                        ];
                    }),
                    // Toutes les permissions (pour faciliter l'affichage)
                    'all_permissions' => $allPermissions->map(function ($permission) use ($directPermissions, $rolePermissions) {
                        return [
                            'id' => $permission->id,
                            'name' => $permission->name,
                            'description' => $permission->description ?? '',
                            'is_direct' => $directPermissions->contains('id', $permission->id),
                            'is_from_role' => $rolePermissions->contains('id', $permission->id)
                        ];
                    })
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des permissions.',
                'error' => config('app.debug') ? $e->getMessage() : 'Une erreur interne s\'est produite.'
            ], 500);
        }
    }

    /**
     * Grouper les permissions par préfixe pour une meilleure organisation
     * Par exemple : "users.create", "users.edit" => groupe "users"
     */
    /**
     * Grouper les permissions par catégorie au lieu du préfixe
     * Utilise la colonne 'category' de la table permissions
     */
    private function groupPermissionsByPrefix($permissions): array
    {
        $grouped = [];
        
        foreach ($permissions as $permission) {
            // Utiliser la catégorie directement depuis la base de données
            $category = $permission->category ?? 'Autres';
            
            if (!isset($grouped[$category])) {
                $grouped[$category] = [];
            }
            
            $grouped[$category][] = [
                'id' => $permission->id,
                'name' => $permission->name,
                'description' => $permission->description ?? '',
                'short_name' => $permission->name // Garder le nom complet pour l'affichage
            ];
        }

        // Trier les groupes par ordre alphabétique
        ksort($grouped);
        
        // Trier les permissions dans chaque groupe par nom
        foreach ($grouped as $category => &$permissions) {
            usort($permissions, function ($a, $b) {
                return strcmp($a['name'], $b['name']);
            });
        }

        return $grouped;
    }

    /**
     * Rechercher des permissions
     * Utile pour la fonctionnalité de recherche en temps réel
     */
    public function searchPermissions(Request $request): JsonResponse
    {
        $search = $request->get('search', '');
        
        $query = Permission::query();
        
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }
        
        $permissions = $query->orderBy('name')->get();
        
        return response()->json([
            'success' => true,
            'permissions' => $permissions->map(function ($permission) {
                return [
                    'id' => $permission->id,
                    'name' => $permission->name,
                    'description' => $permission->description ?? ''
                ];
            })
        ]);
    }

    /**
     * Statistiques des permissions
     * Utile pour afficher des métriques sur la page
     */
    public function getPermissionStats(): JsonResponse
    {
        try {
            // Utiliser les méthodes Spatie pour calculer les statistiques
            $totalPermissions = Permission::count();
            $totalRoles = Role::count();
            $totalUsers = User::count();
            
            // Permissions les plus utilisées
            $mostUsedPermissions = Permission::withCount('roles')
                ->orderBy('roles_count', 'desc')
                ->take(5)
                ->get();
            
            // Rôles avec le plus de permissions
            $rolesWithMostPermissions = Role::withCount('permissions')
                ->orderBy('permissions_count', 'desc')
                ->take(5)
                ->get();

            return response()->json([
                'success' => true,
                'stats' => [
                    'total_permissions' => $totalPermissions,
                    'total_roles' => $totalRoles,
                    'total_users' => $totalUsers,
                    'most_used_permissions' => $mostUsedPermissions,
                    'roles_with_most_permissions' => $rolesWithMostPermissions
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la récupération des statistiques.',
                'error' => config('app.debug') ? $e->getMessage() : 'Une erreur interne s\'est produite.'
            ], 500);
        }
    }
}