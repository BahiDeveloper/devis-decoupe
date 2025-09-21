<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class UserRoleController extends Controller
{
    /**
     * Afficher les rôles d'un utilisateur
     */
    public function index(Request $request, User $user): View|JsonResponse
    {
        // Charger les rôles de l'utilisateur avec leurs permissions
        $userRoles = $user->roles()->with('permissions')->get();
        
        // Récupérer tous les rôles disponibles
        $availableRoles = Role::whereNotIn('id', $userRoles->pluck('id'))
            ->with('permissions')
            ->withCount(['users', 'permissions'])
            ->orderBy('name')
            ->get();

        // Calculer les permissions effectives de l'utilisateur
        $allPermissions = $user->getAllPermissions();
        $directPermissions = $user->getDirectPermissions();
        $rolePermissions = $user->getPermissionsViaRoles();

        $data = [
            'user' => $user,
            'user_roles' => $userRoles->map(function ($role) {
                return $this->formatRoleForResponse($role);
            }),
            'available_roles' => $availableRoles->map(function ($role) {
                return $this->formatRoleForResponse($role);
            }),
            'permissions_summary' => [
                'total_permissions' => $allPermissions->count(),
                'direct_permissions' => $directPermissions->count(),
                'role_permissions' => $rolePermissions->count(),
                'permissions_list' => $allPermissions->pluck('name')->sort()->values()
            ]
        ];

        // Si requête AJAX, retourner JSON
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json($data);
        }

        return view('users.roles.index', $data);
    }

    /**
     * Assigner un rôle à un utilisateur
     */
    public function assign(Request $request, User $user): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'role_id' => 'required|exists:roles,id',
            'reason' => 'nullable|string|max:255'
        ], [
            'role_id.required' => 'Le rôle est obligatoire.',
            'role_id.exists' => 'Le rôle sélectionné n\'existe pas.',
            'reason.max' => 'La raison ne peut pas dépasser 255 caractères.'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Erreurs de validation',
                'errors' => $validator->errors()
            ], 422);
        }

        $role = Role::findOrFail($request->role_id);

        // Vérifier si l'utilisateur a déjà ce rôle
        if ($user->hasRole($role)) {
            return response()->json([
                'success' => false,
                'message' => "L'utilisateur possède déjà le rôle '{$role->name}'."
            ], 409);
        }

        // Vérifications de sécurité
        if (!$this->canAssignRole($role)) {
            return response()->json([
                'success' => false,
                'message' => 'Vous n\'avez pas les permissions pour assigner ce rôle.'
            ], 403);
        }

        try {
            DB::beginTransaction();

            // Assigner le rôle
            $user->assignRole($role);

            // Logger l'action si nécessaire
            $this->logRoleAction('assigned', $user, $role, $request->reason);

            DB::commit();

            // Vider le cache utilisateur
            $this->clearUserCache($user);

            return response()->json([
                'success' => true,
                'message' => "Rôle '{$role->name}' assigné avec succès à {$user->name}.",
                'role' => $this->formatRoleForResponse($role),
                'user_permissions_count' => $user->getAllPermissions()->count()
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'assignation du rôle.',
                'error' => config('app.debug') ? $e->getMessage() : 'Une erreur interne s\'est produite.'
            ], 500);
        }
    }

    /**
     * Retirer un rôle à un utilisateur
     */
    public function remove(Request $request, User $user, Role $role): JsonResponse
    {
        // Vérifier si l'utilisateur a ce rôle
        if (!$user->hasRole($role)) {
            return response()->json([
                'success' => false,
                'message' => "L'utilisateur ne possède pas le rôle '{$role->name}'."
            ], 409);
        }

        // Vérifications de sécurité
        if (!$this->canRemoveRole($user, $role)) {
            return response()->json([
                'success' => false,
                'message' => 'Vous n\'avez pas les permissions pour retirer ce rôle.'
            ], 403);
        }

        // Empêcher de retirer le dernier rôle super-admin
        if ($role->name === 'super-admin' && 
            Role::where('name', 'super-admin')->first()->users()->count() <= 1) {
            return response()->json([
                'success' => false,
                'message' => 'Impossible de retirer le rôle super-admin au dernier super-administrateur.'
            ], 403);
        }

        try {
            DB::beginTransaction();

            // Retirer le rôle
            $user->removeRole($role);

            // Logger l'action
            $this->logRoleAction('removed', $user, $role, $request->reason);

            DB::commit();

            // Vider le cache utilisateur
            $this->clearUserCache($user);

            return response()->json([
                'success' => true,
                'message' => "Rôle '{$role->name}' retiré avec succès à {$user->name}.",
                'user_permissions_count' => $user->getAllPermissions()->count()
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du retrait du rôle.',
                'error' => config('app.debug') ? $e->getMessage() : 'Une erreur interne s\'est produite.'
            ], 500);
        }
    }

    /**
     * Synchroniser les rôles d'un utilisateur
     */
    public function sync(Request $request, User $user): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'role_ids' => 'required|array',
            'role_ids.*' => 'exists:roles,id',
            'reason' => 'nullable|string|max:255'
        ], [
            'role_ids.required' => 'Au moins un rôle doit être sélectionné.',
            'role_ids.array' => 'Les rôles doivent être un tableau.',
            'role_ids.*.exists' => 'Un ou plusieurs rôles sélectionnés n\'existent pas.',
            'reason.max' => 'La raison ne peut pas dépasser 255 caractères.'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Erreurs de validation',
                'errors' => $validator->errors()
            ], 422);
        }

        $newRoles = Role::whereIn('id', $request->role_ids)->get();
        $currentRoles = $user->roles;

        // Vérifications de sécurité pour tous les nouveaux rôles
        foreach ($newRoles as $role) {
            if (!$this->canAssignRole($role)) {
                return response()->json([
                    'success' => false,
                    'message' => "Vous n'avez pas les permissions pour assigner le rôle '{$role->name}'."
                ], 403);
            }
        }

        // Vérifier si on retire le dernier super-admin
        $removedRoles = $currentRoles->diff($newRoles);
        $superAdminRole = Role::where('name', 'super-admin')->first();
        
        if ($superAdminRole && 
            $removedRoles->contains($superAdminRole) && 
            $superAdminRole->users()->count() <= 1) {
            return response()->json([
                'success' => false,
                'message' => 'Impossible de retirer le rôle super-admin au dernier super-administrateur.'
            ], 403);
        }

        try {
            DB::beginTransaction();

            // Synchroniser les rôles
            $user->syncRoles($newRoles);

            // Logger l'action
            $addedRoles = $newRoles->diff($currentRoles);
            $removedRoles = $currentRoles->diff($newRoles);

            foreach ($addedRoles as $role) {
                $this->logRoleAction('assigned', $user, $role, $request->reason);
            }

            foreach ($removedRoles as $role) {
                $this->logRoleAction('removed', $user, $role, $request->reason);
            }

            DB::commit();

            // Vider le cache utilisateur
            $this->clearUserCache($user);

            return response()->json([
                'success' => true,
                'message' => "Rôles synchronisés avec succès pour {$user->name}.",
                'summary' => [
                    'added' => $addedRoles->count(),
                    'removed' => $removedRoles->count(),
                    'total_roles' => $newRoles->count()
                ],
                'user_permissions_count' => $user->getAllPermissions()->count()
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la synchronisation des rôles.',
                'error' => config('app.debug') ? $e->getMessage() : 'Une erreur interne s\'est produite.'
            ], 500);
        }
    }

    /**
     * Vérifier si on peut assigner un rôle
     */
    private function canAssignRole(Role $role): bool
    {
        $currentUser = auth()->user();

        // Super-admin peut tout faire
        if ($currentUser->hasRole('super-admin')) {
            return true;
        }

        // Admin ne peut pas assigner super-admin
        if ($role->name === 'super-admin') {
            return false;
        }

        // Admin peut assigner les autres rôles
        return $currentUser->hasRole('admin');
    }

    /**
     * Vérifier si on peut retirer un rôle
     */
    private function canRemoveRole(User $user, Role $role): bool
    {
        $currentUser = auth()->user();

        // Super-admin peut tout faire (sauf se retirer son propre rôle si c'est le dernier)
        if ($currentUser->hasRole('super-admin')) {
            // Empêcher l'auto-suppression du dernier super-admin
            if ($role->name === 'super-admin' && 
                $currentUser->id === $user->id && 
                Role::where('name', 'super-admin')->first()->users()->count() <= 1) {
                return false;
            }
            return true;
        }

        // Admin ne peut pas retirer super-admin
        if ($role->name === 'super-admin') {
            return false;
        }

        // Admin peut retirer les autres rôles
        return $currentUser->hasRole('admin');
    }

    /**
     * Logger une action sur les rôles
     */
    private function logRoleAction(string $action, User $user, Role $role, ?string $reason = null): void
    {
        // Implémenter le logging selon vos besoins
        // Exemple avec des logs Laravel
        logger()->info("Role {$action}", [
            'user_id' => $user->id,
            'user_name' => $user->name,
            'role_id' => $role->id,
            'role_name' => $role->name,
            'admin_id' => auth()->id(),
            'admin_name' => auth()->user()->name,
            'reason' => $reason,
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent()
        ]);
    }

    /**
     * Vider le cache utilisateur
     */
    private function clearUserCache(User $user): void
    {
        // Vider le cache Spatie
        Cache::forget('spatie.permission.cache');
        
        // Vider d'autres caches utilisateur si nécessaire
        Cache::forget("user.{$user->id}.permissions");
        Cache::forget("user.{$user->id}.roles");
    }

    /**
     * Formater un rôle pour la réponse
     */
    private function formatRoleForResponse(Role $role): array
    {
        $role->loadCount(['users', 'permissions']);

        return [
            'id' => $role->id,
            'name' => $role->name,
            'guard_name' => $role->guard_name,
            'description' => $role->description,
            'users_count' => $role->users_count,
            'permissions_count' => $role->permissions_count,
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
            'can_assign' => $this->canAssignRole($role),
            'can_remove' => true // Sera vérifié dynamiquement selon le contexte
        ];
    }
}