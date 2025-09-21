<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;

class AssignSuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Réinitialiser le cache des permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Chercher l'utilisateur superadmin@dym.ci
        $superAdminUser = User::where('email', 'superadmin@dym.ci')->first();

        // Si l'utilisateur n'existe pas, le créer
        if (!$superAdminUser) {
            $superAdminUser = User::create([
                'name' => 'Super Administrateur',
                'email' => 'superadmin@dym.ci',
                'password' => Hash::make('password'), // Changez ce mot de passe !
                'email_verified_at' => now(),
            ]);
            
            $this->command->info('✅ Utilisateur superadmin@dym.ci créé avec succès');
        } else {
            $this->command->info('ℹ️  Utilisateur superadmin@dym.ci trouvé');
        }

        // Récupérer le rôle super-admin
        $superAdminRole = Role::where('name', 'super-admin')->first();

        if (!$superAdminRole) {
            $this->command->error('❌ Le rôle "super-admin" n\'existe pas. Veuillez d\'abord exécuter PermissionSeeder.');
            return;
        }

        // Attribuer le rôle super-admin à l'utilisateur
        if (!$superAdminUser->hasRole('super-admin')) {
            $superAdminUser->assignRole('super-admin');
            $this->command->info('✅ Rôle "super-admin" attribué à superadmin@dym.ci');
        } else {
            $this->command->info('ℹ️  L\'utilisateur possède déjà le rôle "super-admin"');
        }

        // Afficher les informations finales
        $this->command->info('');
        $this->command->info('🎯 Résumé :');
        $this->command->info("👤 Utilisateur : {$superAdminUser->name} ({$superAdminUser->email})");
        $this->command->info("🔑 Rôles : " . $superAdminUser->roles->pluck('name')->join(', '));
        $this->command->info("🛡️  Permissions : " . $superAdminUser->getAllPermissions()->count() . " permission(s)");
        $this->command->info('');
        $this->command->warn('⚠️  IMPORTANT : Changez le mot de passe par défaut après la première connexion !');
    }
}