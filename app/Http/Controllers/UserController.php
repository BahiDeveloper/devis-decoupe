<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use App\Models\User;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Afficher la liste des utilisateurs avec filtres et pagination
     */
    public function index(Request $request): View|JsonResponse
    {
        // Construction de la requête optimisée
        $query = User::with(['roles'])
            ->select([
                'id', 'name', 'email', 'email_verified_at', 
                'created_at', 'updated_at', 'last_login_at'
            ]);

        // Application des filtres
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                ->orWhere('email', 'LIKE', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            switch ($request->status) {
                case 'verified':
                    $query->whereNotNull('email_verified_at');
                    break;
                case 'unverified':
                    $query->whereNull('email_verified_at');
                    break;
                case 'recent':
                    $query->where('created_at', '>=', now()->subDays(30));
                    break;
                case 'inactive':
                    $query->where(function ($q) {
                        $q->whereNull('last_login_at')
                        ->orWhere('last_login_at', '<=', now()->subDays(90));
                    });
                    break;
            }
        }

        if ($request->filled('role')) {
            $query->whereHas('roles', function ($q) use ($request) {
                $q->where('name', $request->role);
            });
        }

        // Tri
        $sortField = $request->get('sort', 'created_at');
        $sortDirection = $request->get('direction', 'desc');
        
        $allowedSorts = ['name', 'email', 'created_at', 'updated_at', 'last_login_at'];
        if (in_array($sortField, $allowedSorts)) {
            $query->orderBy($sortField, $sortDirection);
        }

        // Pagination
        $perPage = min($request->get('per_page', 15), 50);
        $users = $query->paginate($perPage);

        // Ajout du nombre de rôles pour chaque utilisateur
        $users->getCollection()->transform(function ($user) {
            $user->roles_count = $user->roles->count();
            $user->roles_names = $user->roles->pluck('name');
            $user->is_verified = !is_null($user->email_verified_at);
            $user->status = $this->getUserStatus($user);
            return $user;
        });

        // CORRECTION ICI : Une seule définition des rôles
        // Pour les filtres (tous les rôles pour la liste déroulante)
        $rolesForFilter = Role::select('name')->orderBy('name')->get();
        
        // Pour les formulaires de création/modification (excluant super-admin)
        $roles = Role::select('id', 'name')
            ->where('name', '!=', 'super-admin')
            ->orderBy('name')
            ->get();

        $stats = $this->getUserStats();

        $data = [
            'users' => $users,
            'roles' => $roles,                    // Pour les formulaires
            'rolesForFilter' => $rolesForFilter,  // Pour les filtres
            'stats' => $stats,
            'filters' => $request->only(['search', 'status', 'role', 'sort', 'direction']),
        ];

        // Réponse AJAX pour les requêtes asynchrones
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $data,
                'users' => $users->items(),
                'pagination' => [
                    'current_page' => $users->currentPage(),
                    'last_page' => $users->lastPage(),
                    'per_page' => $users->perPage(),
                    'total' => $users->total(),
                    'from' => $users->firstItem(),
                    'to' => $users->lastItem(),
                ]
            ]);
        }

        // CORRECTION : Retour correct de la vue avec le tableau $data
        return view('users.index', $data);
    }

    /**
     * Créer un nouvel utilisateur
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|min:2',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            // 'roles' => 'nullable|array',
            'roles.*' => 'exists:roles,id',
            'send_notification' => 'boolean'
        ], [
            'name.required' => 'Le nom est obligatoire.',
            'name.min' => 'Le nom doit contenir au moins 2 caractères.',
            'email.required' => 'L\'adresse email est obligatoire.',
            'email.email' => 'L\'adresse email doit être valide.',
            'email.unique' => 'Cette adresse email est déjà utilisée.',
            'password.required' => 'Le mot de passe est obligatoire.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.confirmed' => 'La confirmation du mot de passe ne correspond pas.',
            'roles.*.exists' => 'Un ou plusieurs rôles sélectionnés n\'existent pas.'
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

            // Création de l'utilisateur
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'email_verified_at' => $request->get('verify_email', false) ? now() : null,
            ]);

            // Attribution des rôles
            // if ($request->filled('roles')) {
            //     $roles = Role::whereIn('id', $request->roles)->get();
            //     $user->assignRole($roles);
            // }

            if ($request->filled('role_id')) {
                $role = Role::find($request->role_id);
                if ($role) {
                    $user->assignRole($role);
                }
            }


            // Rechargement avec les relations
            $user->load('roles');
            $user->roles_count = $user->roles->count();
            $user->roles_names = $user->roles->pluck('name');
            $user->is_verified = !is_null($user->email_verified_at);
            $user->status = $this->getUserStatus($user);

            DB::commit();

            // Vider le cache
            $this->clearUsersCache();

            // Logger l'action
            $this->logUserAction('created', $user, 'Utilisateur créé via l\'interface admin');

            // Envoyer une notification (optionnel)
            if ($request->get('send_notification', false)) {
                // TODO: Implémenter l'envoi de notification
                // $user->notify(new WelcomeNotification($request->password));
            }

            return response()->json([
                'success' => true,
                'message' => "Utilisateur '{$user->name}' créé avec succès.",
                'user' => $user,
                'stats' => $this->getUserStats()
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la création de l\'utilisateur.',
                'error' => config('app.debug') ? $e->getMessage() : 'Une erreur interne s\'est produite.'
            ], 500);
        }
    }

    /**
     * Afficher les détails d'un utilisateur
     */
    public function show(User $user): JsonResponse
    {
        $user->load(['roles.permissions']);
        
        return response()->json([
            'success' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
                'last_login_at' => $user->last_login_at,
                'roles' => $user->roles->map(function ($role) {
                    return [
                        'id' => $role->id,
                        'name' => $role->name,
                        'permissions_count' => $role->permissions->count()
                    ];
                }),
                'roles_count' => $user->roles->count(),
                'roles_names' => $user->roles->pluck('name'),
                'is_verified' => !is_null($user->email_verified_at),
                'status' => $this->getUserStatus($user),
                'permissions' => $user->getAllPermissions()->pluck('name')
            ]
        ]);
    }

    /**
     * Mettre à jour un utilisateur
     */
    public function update(Request $request, User $user): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|min:2',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => 'nullable|string|min:8|confirmed',
            'roles.*' => 'exists:roles,id',
            'verify_email' => 'boolean'
        ], [
            'name.required' => 'Le nom est obligatoire.',
            'name.min' => 'Le nom doit contenir au moins 2 caractères.',
            'email.required' => 'L\'adresse email est obligatoire.',
            'email.email' => 'L\'adresse email doit être valide.',
            'email.unique' => 'Cette adresse email est déjà utilisée.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.confirmed' => 'La confirmation du mot de passe ne correspond pas.',
            'roles.*.exists' => 'Un ou plusieurs rôles sélectionnés n\'existent pas.'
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

            // Mise à jour des informations de base
            $updateData = [
                'name' => $request->name,
                'email' => $request->email,
            ];

            // Mise à jour du mot de passe si fourni
            if ($request->filled('password')) {
                $updateData['password'] = Hash::make($request->password);
            }

            // Gestion de la vérification email
            if ($request->has('verify_email')) {
                $updateData['email_verified_at'] = $request->verify_email ? now() : null;
            }

            $user->update($updateData);

            // Mise à jour des rôles
            // if ($request->has('roles')) {
            //     $roles = Role::whereIn('id', $request->roles ?? [])->get();
            //     $user->syncRoles($roles);
            // }

            if ($request->has('role_id')) {
                if ($request->role_id) {
                    $role = Role::find($request->role_id);
                    $user->syncRoles($role ? [$role] : []);
                } else {
                    $user->syncRoles([]);
                }
            }

            // Rechargement avec les relations
            $user->load('roles');
            $user->roles_count = $user->roles->count();
            $user->roles_names = $user->roles->pluck('name');
            $user->is_verified = !is_null($user->email_verified_at);
            $user->status = $this->getUserStatus($user);

            DB::commit();

            // Vider le cache
            $this->clearUsersCache();

            // Logger l'action
            $this->logUserAction('updated', $user, 'Utilisateur modifié via l\'interface admin');

            return response()->json([
                'success' => true,
                'message' => "Utilisateur '{$user->name}' modifié avec succès.",
                'user' => $user,
                'stats' => $this->getUserStats()
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la modification de l\'utilisateur.',
                'error' => config('app.debug') ? $e->getMessage() : 'Une erreur interne s\'est produite.'
            ], 500);
        }
    }

    /**
     * Supprimer un utilisateur
     */
    public function destroy(User $user): JsonResponse
    {
        // Vérifications de sécurité
        if ($user->id === auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Vous ne pouvez pas supprimer votre propre compte.'
            ], 403);
        }

        if ($user->hasRole('super-admin') && !auth()->user()->hasRole('super-admin')) {
            return response()->json([
                'success' => false,
                'message' => 'Seul un super-admin peut supprimer un autre super-admin.'
            ], 403);
        }

        try {
            DB::beginTransaction();

            $userName = $user->name;
            
            // Logger l'action avant suppression
            $this->logUserAction('deleted', $user, 'Utilisateur supprimé via l\'interface admin');

            // Suppression
            $user->delete();

            DB::commit();

            // Vider le cache
            $this->clearUsersCache();

            return response()->json([
                'success' => true,
                'message' => "Utilisateur '{$userName}' supprimé avec succès.",
                'stats' => $this->getUserStats()
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la suppression de l\'utilisateur.',
                'error' => config('app.debug') ? $e->getMessage() : 'Une erreur interne s\'est produite.'
            ], 500);
        }
    }

    /**
     * Actions en lot sur les utilisateurs
     */
    public function bulkAction(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'action' => 'required|in:delete,verify,unverify,activate,deactivate',
            'users' => 'required|array|min:1',
            'users.*' => 'exists:users,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Données invalides',
                'errors' => $validator->errors()
            ], 422);
        }

        $userIds = $request->users;
        $action = $request->action;
        
        // Sécurité : empêcher les actions sur son propre compte
        if (in_array(auth()->id(), $userIds)) {
            return response()->json([
                'success' => false,
                'message' => 'Vous ne pouvez pas effectuer cette action sur votre propre compte.'
            ], 403);
        }

        try {
            DB::beginTransaction();

            $users = User::whereIn('id', $userIds)->get();
            $processedCount = 0;
            $errors = [];

            foreach ($users as $user) {
                try {
                    switch ($action) {
                        case 'delete':
                            if ($user->hasRole('super-admin') && !auth()->user()->hasRole('super-admin')) {
                                $errors[] = "Impossible de supprimer {$user->name} (super-admin)";
                                continue 2;
                            }
                            $user->delete();
                            break;

                        case 'verify':
                            $user->update(['email_verified_at' => now()]);
                            break;

                        case 'unverify':
                            $user->update(['email_verified_at' => null]);
                            break;

                        case 'activate':
                            // Logique d'activation si vous avez un champ 'active'
                            // $user->update(['active' => true]);
                            break;

                        case 'deactivate':
                            // Logique de désactivation
                            // $user->update(['active' => false]);
                            break;
                    }

                    $this->logUserAction($action, $user, "Action en lot: {$action}");
                    $processedCount++;

                } catch (\Exception $e) {
                    $errors[] = "Erreur pour {$user->name}: " . $e->getMessage();
                }
            }

            DB::commit();

            // Vider le cache
            $this->clearUsersCache();

            $message = "{$processedCount} utilisateur(s) traité(s) avec succès.";
            if (!empty($errors)) {
                $message .= " Erreurs: " . implode(', ', $errors);
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'processed' => $processedCount,
                'errors' => $errors,
                'stats' => $this->getUserStats()
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du traitement en lot.',
                'error' => config('app.debug') ? $e->getMessage() : 'Une erreur interne s\'est produite.'
            ], 500);
        }
    }

    /**
     * Récupérer les statistiques des utilisateurs
     */
    private function getUserStats(): array
    {
        return Cache::remember('users.stats', 300, function () {
            $totalUsers = User::count();
            $verifiedUsers = User::whereNotNull('email_verified_at')->count();
            $recentUsers = User::where('created_at', '>=', now()->subDays(30))->count();
            $activeUsers = User::where('last_login_at', '>=', now()->subDays(30))->count();
            
            $mostActiveRole = User::select('roles.name', DB::raw('count(*) as users_count'))
                ->join('model_has_roles', 'users.id', '=', 'model_has_roles.model_id')
                ->join('roles', 'model_has_roles.role_id', '=', 'roles.id')
                ->where('model_has_roles.model_type', User::class)
                ->groupBy('roles.name')
                ->orderBy('users_count', 'desc')
                ->first();

            return [
                'total_users' => $totalUsers,
                'verified_users' => $verifiedUsers,
                'unverified_users' => $totalUsers - $verifiedUsers,
                'recent_users' => $recentUsers,
                'active_users' => $activeUsers,
                'verification_rate' => $totalUsers > 0 ? round(($verifiedUsers / $totalUsers) * 100, 1) : 0,
                'most_active_role' => $mostActiveRole ? [
                    'name' => $mostActiveRole->name,
                    'users_count' => $mostActiveRole->users_count
                ] : null
            ];
        });
    }

    /**
     * Déterminer le statut d'un utilisateur
     */
    private function getUserStatus(User $user): string
    {
        if (is_null($user->email_verified_at)) {
            return 'unverified';
        }

        if (is_null($user->last_login_at)) {
            return 'new';
        }

        if ($user->last_login_at->diffInDays(now()) > 90) {
            return 'inactive';
        }

        if ($user->last_login_at->diffInDays(now()) <= 7) {
            return 'active';
        }

        return 'normal';
    }

    /**
     * Logger une action sur un utilisateur
     */
    private function logUserAction(string $action, User $user, string $context = ''): void
    {
        logger()->info("User {$action}", [
            'target_user_id' => $user->id,
            'target_user_name' => $user->name,
            'target_user_email' => $user->email,
            'admin_id' => auth()->id(),
            'admin_name' => auth()->user()->name,
            'context' => $context,
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent()
        ]);
    }

    /**
     * Vider le cache des utilisateurs
     */
    private function clearUsersCache(): void
    {
        Cache::forget('users.stats');
        Cache::forget('spatie.permission.cache');
        
        // Vider le cache des utilisateurs individuels si vous en utilisez
        // Cache::tags(['users'])->flush();
    }
}