<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Permission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class UserPermissionController extends Controller
{
    /**
     * Afficher les permissions d'un utilisateur
     */
    public function index(Request $request, User $user): View|JsonResponse
    {
        // Charger toutes les permissions de l'utilisateur
        $allPermissions = $user->getAllPermissions();
        $directPermissions = $user->getDirectPermissions();
        $rolePermissions = $user->getPermissionsViaRoles();

        // Récupérer toutes les permissions disponibles
        $availablePermissions = Permission::whereNotIn('id', $directPermissions->pluck('id'))
            ->orderBy('name')
            ->get();

        // Organiser les permissions par catégorie
        $permissionsByCategory = $this->organizePermissionsByCategory($allPermissions);
        $availableByCategory = $this->organizePermissionsByCategory($availablePermissions);

        $data = [
            'user' => $user,
            'permissions_summary' => [
                'total_permissions' => $allPermissions->count(),
                'direct_permissions' => $directPermissions->count(),
                'role_permissions' => $rolePermissions->count(),
                'inherited_from_roles' => $rolePermissions->pluck('name')->sort()->values(),
                'direct_only' => $directPermissions->pluck('name')->sort()->values()
            ],
            'direct_permissions' => $directPermissions->map(function ($permission) {
                return $this->formatPermissionForResponse($permission, 'direct');
            }),
            'role_permissions' => $rolePermissions->map(function ($permission) use ($user) {
                return $this->formatPermissionForResponse($permission, 'role', $this->getPermissionRoles($user, $permission));
            }),
            'available_permissions' => $availablePermissions->map(function ($permission) {
                return $this->formatPermissionForResponse($permission, 'available');
            }),
            'permissions_by_category' => $permissionsByCategory,
            'available_by_category' => $availableByCategory,
            'user_roles' => $user->roles->pluck('name')
        ];

        // Si requête AJAX, retourner JSON
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json($data);
        }

        return view('users.permissions.index', $data);
    }

    /**
     * Assigner une permission directe à un utilisateur
     */
    public function assign(Request $request, User $user): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'permission_id' => 'required|exists:permissions,id',
            'reason' => 'nullable|string|max:255',
            'expires_at' => 'nullable|date|after:now'
        ], [
            'permission_id.required' => 'La permission est obligatoire.',
            'permission_id.exists' => 'La permission sélectionnée n\'existe pas.',
            'reason.max' => 'La raison ne peut pas dépasser 255 caractères.',
            'expires_at.date' => 'La date d\'expiration doit être une date valide.',
            'expires_at.after' => 'La date d\'expiration doit être dans le futur.'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Erreurs de validation',
                'errors' => $validator->errors()
            ], 422);
        }

        $permission = Permission::findOrFail($request->permission_id);

        // Vérifier si l'utilisateur a déjà cette permission (directe ou via rôle)
        if ($user->hasPermissionTo($permission)) {
            // Vérifier si c'est une permission directe
            if ($user->hasDirectPermission($permission)) {
                return response()->json([
                    'success' => false,
                    'message' => "L'utilisateur possède déjà la permission '{$permission->name}' de manière directe."
                ], 409);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => "L'utilisateur possède déjà la permission '{$permission->name}' via ses rôles.",
                    'info' => 'Cette permission est héritée des rôles de l\'utilisateur.'
                ], 409);
            }
        }

        // Vérifications de sécurité
        if (!$this->canAssignPermission($permission)) {
            return response()->json([
                'success' => false,
                'message' => 'Vous n\'avez pas les permissions pour assigner cette permission.'
            ], 403);
        }

        try {
            DB::beginTransaction();

            // Assigner la permission directe
            $user->givePermissionTo($permission);

            // Logger l'action
            $this->logPermissionAction('assigned', $user, $permission, $request->reason, $request->expires_at);

            // Gérer l'expiration si spécifiée (nécessite une table custom ou un job)
            if ($request->expires_at) {
                $this->schedulePermissionExpiration($user, $permission, $request->expires_at);
            }

            DB::commit();

            // Vider le cache utilisateur
            $this->clearUserCache($user);

            return response()->json([
                'success' => true,
                'message' => "Permission '{$permission->name}' assignée avec succès à {$user->name}.",
                'permission' => $this->formatPermissionForResponse($permission, 'direct'),
                'expires_at' => $request->expires_at,
                'user_permissions_count' => $user->getAllPermissions()->count()
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'assignation de la permission.',
                'error' => config('app.debug') ? $e->getMessage() : 'Une erreur interne s\'est produite.'
            ], 500);
        }
    }

    /**
     * Retirer une permission directe à un utilisateur
     */
    public function remove(Request $request, User $user, Permission $permission): JsonResponse
    {
        // Vérifier si l'utilisateur a cette permission directe
        if (!$user->hasDirectPermission($permission)) {
            // Vérifier s'il l'a via les rôles
            if ($user->hasPermissionTo($permission)) {
                return response()->json([
                    'success' => false,
                    'message' => "Cette permission est héritée des rôles de l'utilisateur et ne peut pas être retirée individuellement.",
                    'info' => 'Pour retirer cette permission, vous devez modifier les rôles de l\'utilisateur.'
                ], 409);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => "L'utilisateur ne possède pas la permission '{$permission->name}' de manière directe."
                ], 409);
            }
        }

        // Vérifications de sécurité
        if (!$this->canRemovePermission($permission)) {
            return response()->json([
                'success' => false,
                'message' => 'Vous n\'avez pas les permissions pour retirer cette permission.'
            ], 403);
        }

        try {
            DB::beginTransaction();

            // Retirer la permission directe
            $user->revokePermissionTo($permission);

            // Logger l'action
            $this->logPermissionAction('removed', $user, $permission, $request->reason);

            DB::commit();

            // Vider le cache utilisateur
            $this->clearUserCache($user);

            return response()->json([
                'success' => true,
                'message' => "Permission '{$permission->name}' retirée avec succès à {$user->name}.",
                'user_permissions_count' => $user->getAllPermissions()->count()
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du retrait de la permission.',
                'error' => config('app.debug') ? $e->getMessage() : 'Une erreur interne s\'est produite.'
            ], 500);
        }
    }

    /**
     * Synchroniser les permissions directes d'un utilisateur
     */
    public function sync(Request $request, User $user): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'permission_ids' => 'required|array',
            'permission_ids.*' => 'exists:permissions,id',
            'reason' => 'nullable|string|max:255'
        ], [
            'permission_ids.required' => 'Au moins une permission doit être sélectionnée.',
            'permission_ids.array' => 'Les permissions doivent être un tableau.',
            'permission_ids.*.exists' => 'Une ou plusieurs permissions sélectionnées n\'existent pas.',
            'reason.max' => 'La raison ne peut pas dépasser 255 caractères.'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Erreurs de validation',
                'errors' => $validator->errors()
            ], 422);
        }

        $newPermissions = Permission::whereIn('id', $request->permission_ids)->get();
        $currentDirectPermissions = $user->getDirectPermissions();

        // Vérifications de sécurité pour toutes les nouvelles permissions
        foreach ($newPermissions as $permission) {
            if (!$this->canAssignPermission($permission)) {
                return response()->json([
                    'success' => false,
                    'message' => "Vous n'avez pas les permissions pour assigner '{$permission->name}'."
                ], 403);
            }
        }

        try {
            DB::beginTransaction();

            // Synchroniser les permissions directes uniquement
            $user->syncPermissions($newPermissions);

            // Logger les changements
            $addedPermissions = $newPermissions->diff($currentDirectPermissions);
            $removedPermissions = $currentDirectPermissions->diff($newPermissions);

            foreach ($addedPermissions as $permission) {
                $this->logPermissionAction('assigned', $user, $permission, $request->reason);
            }

            foreach ($removedPermissions as $permission) {
                $this->logPermissionAction('removed', $user, $permission, $request->reason);
            }

            DB::commit();

            // Vider le cache utilisateur
            $this->clearUserCache($user);

            return response()->json([
                'success' => true,
                'message' => "Permissions directes synchronisées avec succès pour {$user->name}.",
                'summary' => [
                    'added' => $addedPermissions->count(),
                    'removed' => $removedPermissions->count(),
                    'total_direct_permissions' => $newPermissions->count()
                ],
                'user_permissions_count' => $user->getAllPermissions()->count()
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
     * Vérifier si on peut assigner une permission
     */
    private function canAssignPermission(Permission $permission): bool
    {
        $currentUser = auth()->user();

        // Super-admin peut tout faire
        if ($currentUser->hasRole('super-admin')) {
            return true;
        }

        // Admin ne peut pas assigner certaines permissions critiques
        $criticalPermissions = [
            'manage permissions',
            'manage super-admin',
            'access system settings'
        ];

        if (in_array($permission->name, $criticalPermissions)) {
            return false;
        }

        // Admin peut assigner les autres permissions
        return $currentUser->hasRole('admin');
    }

    /**
     * Vérifier si on peut retirer une permission
     */
    private function canRemovePermission(Permission $permission): bool
    {
        // Même logique que l'assignation
        return $this->canAssignPermission($permission);
    }

    /**
     * Organiser les permissions par catégorie
     */
    private function organizePermissionsByCategory($permissions): array
    {
        return $permissions->groupBy(function ($permission) {
            return $permission->category ?? 'Général';
        })->map(function ($categoryPermissions) {
            return $categoryPermissions->sortBy('name')->values();
        })->sortKeys()->toArray();
    }

    /**
     * Obtenir les rôles qui donnent une permission à un utilisateur
     */
    private function getPermissionRoles(User $user, Permission $permission): array
    {
        return $user->roles()
            ->whereHas('permissions', function ($query) use ($permission) {
                $query->where('permissions.id', $permission->id);
            })
            ->pluck('name')
            ->toArray();
    }

    /**
     * Logger une action sur les permissions
     */
    private function logPermissionAction(string $action, User $user, Permission $permission, ?string $reason = null, ?string $expiresAt = null): void
    {
        logger()->info("Permission {$action}", [
            'user_id' => $user->id,
            'user_name' => $user->name,
            'permission_id' => $permission->id,
            'permission_name' => $permission->name,
            'admin_id' => auth()->id(),
            'admin_name' => auth()->user()->name,
            'reason' => $reason,
            'expires_at' => $expiresAt,
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent()
        ]);
    }

    /**
     * Planifier l'expiration d'une permission (pour implémentation future)
     */
    private function schedulePermissionExpiration(User $user, Permission $permission, string $expiresAt): void
    {
        // TODO: Implémenter avec des jobs Laravel ou une table custom
        // Exemple avec une table user_permission_expirations
        /*
        DB::table('user_permission_expirations')->insert([
            'user_id' => $user->id,
            'permission_id' => $permission->id,
            'expires_at' => $expiresAt,
            'created_at' => now(),
            'updated_at' => now()
        ]);
        */
    }

    /**
     * Vider le cache utilisateur
     */
    private function clearUserCache(User $user): void
    {
        Cache::forget('spatie.permission.cache');
        Cache::forget("user.{$user->id}.permissions");
        Cache::forget("user.{$user->id}.roles");
    }

    /**
     * Formater une permission pour la réponse
     */
    private function formatPermissionForResponse(Permission $permission, string $source = 'direct', array $roles = []): array
    {
        return [
            'id' => $permission->id,
            'name' => $permission->name,
            'guard_name' => $permission->guard_name,
            'description' => $permission->description,
            'category' => $permission->category ?? 'Général',
            'source' => $source, // 'direct', 'role', 'available'
            'inherited_from_roles' => $roles,
            'created_at' => $permission->created_at->toISOString(),
            'updated_at' => $permission->updated_at->toISOString(),
            'is_system_permission' => $this->isSystemPermission($permission->name),
            'can_assign' => $this->canAssignPermission($permission),
            'can_remove' => $source === 'direct' ? $this->canRemovePermission($permission) : false
        ];
    }

    /**
     * Vérifier si une permission est système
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