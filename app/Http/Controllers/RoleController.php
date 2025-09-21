<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class RoleController extends Controller
{
    /**
     * Afficher la liste des rôles
     */
    public function index(Request $request): View|JsonResponse
    {
        // Requête de base avec les permissions associées
        $query = Role::with(['permissions'])
            ->withCount('users')
            ->orderBy('name');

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

        // Filtrage par nombre d'utilisateurs
        if ($request->filled('users_count')) {
            switch ($request->users_count) {
                case 'empty':
                    $query->having('users_count', '=', 0);
                    break;
                case 'low':
                    $query->having('users_count', '>', 0)
                          ->having('users_count', '<=', 5);
                    break;
                case 'medium':
                    $query->having('users_count', '>', 5)
                          ->having('users_count', '<=', 20);
                    break;
                case 'high':
                    $query->having('users_count', '>', 20);
                    break;
            }
        }

        // Tri
        $sortField = $request->get('sort', 'name');
        $sortDirection = $request->get('direction', 'asc');
        
        $allowedSortFields = ['name', 'guard_name', 'users_count', 'created_at'];
        if (in_array($sortField, $allowedSortFields)) {
            if ($sortField === 'users_count') {
                $query->orderBy('users_count', $sortDirection);
            } else {
                $query->orderBy($sortField, $sortDirection);
            }
        }

        // Pagination
        $perPage = $request->get('per_page', 15);
        $roles = $query->paginate($perPage);

        // Statistiques
        $stats = $this->calculateStats();

        // Liste des permissions pour les modaux
        $permissions = Permission::orderBy('name')->get();
        
        // Guards disponibles
        $guards = collect(config('auth.guards'))->keys()->toArray();

        // Si requête AJAX, retourner JSON
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'roles' => $roles,
                'stats' => $stats,
                'permissions' => $permissions,
                'guards' => $guards
            ]);
        }

        return view('roles.index', compact('roles', 'stats', 'permissions', 'guards'));
    }

    /**
     * Créer un nouveau rôle
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9\s_-]+$/',
                Rule::unique('roles')->where(function ($query) use ($request) {
                    return $query->where('guard_name', $request->guard_name ?? 'web');
                })
            ],
            // 'guard_name' => 'required|string|in:web,api',
            'description' => 'required|string|max:1000',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id'
        ], [
            'name.required' => 'Le nom du rôle est obligatoire.',
            'name.unique' => 'Ce nom de rôle existe déjà pour ce guard.',
            'name.regex' => 'Le nom ne peut contenir que des lettres, chiffres, espaces, tirets et underscores.',
            // 'guard_name.required' => 'Le guard est obligatoire.',
            // 'guard_name.in' => 'Le guard doit être web ou api.',
            'description.required' => 'La description est obligatoire.',
            'description.max' => 'La description ne peut pas dépasser 1000 caractères.',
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

            // Créer le rôle
            $role = Role::create([
                'name' => $request->name,
                'guard_name' => 'web',
                'description' => $request->description
            ]);

            // Assigner les permissions si spécifiées
            if ($request->filled('permissions')) {
                $permissions = Permission::whereIn('id', $request->permissions)->get();
                $role->syncPermissions($permissions);
            }

            DB::commit();

            // Recharger avec les relations
            $role->load(['permissions']);
            $role->loadCount('users');

            return response()->json([
                'success' => true,
                'message' => 'Rôle créé avec succès !',
                'role' => $this->formatRoleForResponse($role)
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création du rôle.',
                'error' => config('app.debug') ? $e->getMessage() : 'Une erreur interne s\'est produite.'
            ], 500);
        }
    }

    /**
     * Afficher un rôle spécifique
     */
    public function show(Role $role): View|JsonResponse
    {
        $role->load(['permissions', 'users']);
        
        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'role' => $this->formatRoleForResponse($role)
            ]);
        }

        return view('roles.show', compact('role'));
    }

    /**
     * Mettre à jour un rôle
     */
    public function update(Request $request, Role $role): JsonResponse
    {
        // Empêcher la modification de certains rôles système
        // if (in_array($role->name, ['super-admin', 'admin']) && !auth()->user()->hasRole('super-admin')) {
        //     return response()->json([
        //         'success' => false,
        //         'message' => 'Vous n\'avez pas les permissions pour modifier ce rôle système.'
        //     ], 403);
        // }

        $validator = Validator::make($request->all(), [
            'name' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9\s_-]+$/',
                Rule::unique('roles')->ignore($role->id)->where(function ($query) use ($request) {
                    return $query->where('guard_name', $request->guard_name ?? $role->guard_name);
                })
            ],
            'guard_name' => 'required|string|in:web,api',
            'description' => 'required|string|max:1000',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id'
        ], [
            'name.required' => 'Le nom du rôle est obligatoire.',
            'name.unique' => 'Ce nom de rôle existe déjà pour ce guard.',
            'name.regex' => 'Le nom ne peut contenir que des lettres, chiffres, espaces, tirets et underscores.',
            'guard_name.required' => 'Le guard est obligatoire.',
            'guard_name.in' => 'Le guard doit être web ou api.',
            'description.required' => 'La description est obligatoire.',
            'description.max' => 'La description ne peut pas dépasser 1000 caractères.',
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

            // Mettre à jour le rôle
            $role->update([
                'name' => $request->name,
                'guard_name' => $request->guard_name,
                'description' => $request->description
            ]);

            // Synchroniser les permissions
            if ($request->has('permissions')) {
                if ($request->filled('permissions')) {
                    $permissions = Permission::whereIn('id', $request->permissions)->get();
                    $role->syncPermissions($permissions);
                } else {
                    // Si permissions est un tableau vide, supprimer toutes les permissions
                    $role->syncPermissions([]);
                }
            }

            DB::commit();

            // Recharger avec les relations
            $role->load(['permissions']);
            $role->loadCount('users');

            return response()->json([
                'success' => true,
                'message' => 'Rôle modifié avec succès !',
                'role' => $this->formatRoleForResponse($role)
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la modification du rôle.',
                'error' => config('app.debug') ? $e->getMessage() : 'Une erreur interne s\'est produite.'
            ], 500);
        }
    }

    /**
     * Supprimer un rôle
     */
    public function destroy(Role $role): JsonResponse
    {
        // Empêcher la suppression de certains rôles système
        if (in_array($role->name, ['super-admin', 'admin'])) {
            return response()->json([
                'success' => false,
                'message' => 'Impossible de supprimer ce rôle système.'
            ], 403);
        }

        // Vérifier si le rôle est utilisé par des utilisateurs
        $usersCount = $role->users()->count();
        if ($usersCount > 0) {
            return response()->json([
                'success' => false,
                'message' => "Impossible de supprimer ce rôle car il est assigné à {$usersCount} utilisateur(s). Veuillez d'abord réassigner ces utilisateurs à d'autres rôles.",
                'usage_count' => $usersCount,
                'can_force_delete' => auth()->user()->hasRole('super-admin')
            ], 409);
        }

        try {
            DB::beginTransaction();

            // Détacher toutes les permissions
            $role->syncPermissions([]);
            
            // Supprimer le rôle
            $role->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Rôle supprimé avec succès !'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression du rôle.',
                'error' => config('app.debug') ? $e->getMessage() : 'Une erreur interne s\'est produite.'
            ], 500);
        }
    }

    /**
     * Suppression forcée (pour super-admin uniquement)
     */
    public function forceDestroy(Role $role): JsonResponse
    {
        if (!auth()->user()->hasRole('super-admin')) {
            return response()->json([
                'success' => false,
                'message' => 'Seuls les super-administrateurs peuvent forcer la suppression.'
            ], 403);
        }

        // Empêcher la suppression de certains rôles système
        if (in_array($role->name, ['super-admin', 'admin'])) {
            return response()->json([
                'success' => false,
                'message' => 'Impossible de supprimer ce rôle système, même en mode forcé.'
            ], 403);
        }

        try {
            DB::beginTransaction();

            $usersCount = $role->users()->count();

            // Détacher le rôle de tous les utilisateurs
            $role->users()->detach();
            
            // Détacher toutes les permissions
            $role->syncPermissions([]);
            
            // Supprimer le rôle
            $role->delete();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Rôle supprimé avec succès ! {$usersCount} utilisateur(s) ont été dissociés de ce rôle."
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression forcée du rôle.',
                'error' => config('app.debug') ? $e->getMessage() : 'Une erreur interne s\'est produite.'
            ], 500);
        }
    }

    /**
     * Actions en lot
     */
    public function bulkAction(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'action' => 'required|in:delete,export,duplicate',
            'roles' => 'required|array|min:1',
            'roles.*' => 'exists:roles,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Données invalides',
                'errors' => $validator->errors()
            ], 422);
        }

        $roles = Role::whereIn('id', $request->roles)->get();
        $action = $request->action;

        switch ($action) {
            case 'delete':
                return $this->bulkDelete($roles);
            case 'export':
                return $this->bulkExport($roles);
            case 'duplicate':
                return $this->bulkDuplicate($roles);
            default:
                return response()->json([
                    'success' => false,
                    'message' => 'Action non supportée'
                ], 400);
        }
    }

    /**
     * Calculer les statistiques
     */
    private function calculateStats(): array
    {
        $totalRoles = Role::count();
        $webRoles = Role::where('guard_name', 'web')->count();
        $apiRoles = Role::where('guard_name', 'api')->count();
        $rolesWithUsers = Role::has('users')->count();
        $emptyRoles = Role::doesntHave('users')->count();
        
        // Rôle le plus utilisé
        $mostUsedRole = Role::withCount('users')
            ->orderBy('users_count', 'desc')
            ->first();

        // Moyenne des permissions par rôle
        $avgPermissions = Role::withCount('permissions')
            ->get()
            ->avg('permissions_count');

        return [
            'total_roles' => $totalRoles,
            'web_roles' => $webRoles,
            'api_roles' => $apiRoles,
            'roles_with_users' => $rolesWithUsers,
            'empty_roles' => $emptyRoles,
            'most_used_role' => $mostUsedRole ? [
                'name' => $mostUsedRole->name,
                'users_count' => $mostUsedRole->users_count
            ] : null,
            'avg_permissions' => round($avgPermissions, 1)
        ];
    }

    /**
     * Formater un rôle pour la réponse
     */
    private function formatRoleForResponse(Role $role): array
    {
        return [
            'id' => $role->id,
            'name' => $role->name,
            'guard_name' => $role->guard_name,
            'description' => $role->description,
            'users_count' => $role->users_count ?? $role->users()->count(),
            'permissions_count' => $role->permissions_count ?? $role->permissions()->count(),
            'permissions' => $role->permissions->map(function ($permission) {
                return [
                    'id' => $permission->id,
                    'name' => $permission->name,
                    'description' => $permission->description ?? ''
                ];
            }),
            'created_at' => $role->created_at->toISOString(),
            'updated_at' => $role->updated_at->toISOString(),
            'is_system_role' => in_array($role->name, ['super-admin', 'admin']),
            'can_edit' => !in_array($role->name, ['super-admin', 'admin']) || auth()->user()->hasRole('super-admin'),
            'can_delete' => !in_array($role->name, ['super-admin', 'admin']) && $role->users()->count() === 0
        ];
    }

    /**
     * Suppression en lot
     */
    private function bulkDelete($roles): JsonResponse
    {
        $deletedCount = 0;
        $errors = [];

        foreach ($roles as $role) {
            // Vérifier les rôles système
            if (in_array($role->name, ['super-admin', 'admin'])) {
                $errors[] = "Le rôle '{$role->name}' ne peut pas être supprimé (rôle système).";
                continue;
            }

            // Vérifier si le rôle est utilisé
            $usersCount = $role->users()->count();
            if ($usersCount > 0) {
                $errors[] = "Le rôle '{$role->name}' ne peut pas être supprimé car il est assigné à {$usersCount} utilisateur(s).";
                continue;
            }

            try {
                $role->syncPermissions([]);
                $role->delete();
                $deletedCount++;
            } catch (\Exception $e) {
                $errors[] = "Erreur lors de la suppression du rôle '{$role->name}': " . $e->getMessage();
            }
        }

        if ($deletedCount > 0 && empty($errors)) {
            return response()->json([
                'success' => true,
                'message' => "{$deletedCount} rôle(s) supprimé(s) avec succès !"
            ]);
        } elseif ($deletedCount > 0) {
            return response()->json([
                'success' => true,
                'message' => "{$deletedCount} rôle(s) supprimé(s). Certaines suppressions ont échoué.",
                'errors' => $errors
            ], 207); // Multi-Status
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Aucun rôle n\'a pu être supprimé.',
                'errors' => $errors
            ], 400);
        }
    }

    /**
     * Export en lot
     */
    private function bulkExport($roles): JsonResponse
    {
        // TODO: Implémenter l'export (CSV, Excel, etc.)
        return response()->json([
            'success' => false,
            'message' => 'Fonctionnalité d\'export en cours de développement.'
        ], 501);
    }

    /**
     * Duplication en lot
     */
    private function bulkDuplicate($roles): JsonResponse
    {
        $duplicatedCount = 0;
        $errors = [];

        foreach ($roles as $role) {
            try {
                $newName = $role->name . '_copy_' . time();
                
                $newRole = Role::create([
                    'name' => $newName,
                    'guard_name' => $role->guard_name,
                    'description' => $role->description . ' (Copie)'
                ]);

                // Copier les permissions
                $permissions = $role->permissions;
                $newRole->syncPermissions($permissions);

                $duplicatedCount++;
            } catch (\Exception $e) {
                $errors[] = "Erreur lors de la duplication du rôle '{$role->name}': " . $e->getMessage();
            }
        }

        if ($duplicatedCount > 0) {
            return response()->json([
                'success' => true,
                'message' => "{$duplicatedCount} rôle(s) dupliqué(s) avec succès !",
                'errors' => $errors
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Aucun rôle n\'a pu être dupliqué.',
                'errors' => $errors
            ], 400);
        }
    }
}