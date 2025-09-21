<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class AllRoleSeeder extends Seeder
{
   /**
     * Créer les rôles pour DYM Manufacture
     */
    public function run()
    {
        // ==========================================
        // CRÉATION DES RÔLES
        // ==========================================
        
        $roles = [
            'super-admin',
            'admin', 
            'commercial',
            'bureau-etude'
        ];

        // Créer tous les rôles
        foreach ($roles as $roleName) {
            Role::firstOrCreate(['name' => $roleName]);
            echo "✅ Rôle '{$roleName}' créé\n";
        }

        echo "✅ " . count($roles) . " rôles créés au total\n";

        // ==========================================
        // ASSIGNATION RÔLE SUPER-ADMIN AU PREMIER USER
        // ==========================================
        
        $firstUser = User::first();
        if ($firstUser) {
            // Retirer tous les rôles existants
            $firstUser->syncRoles([]);
            
            // Assigner le rôle super-admin
            $firstUser->assignRole('super-admin');
            
            echo "✅ Rôle 'super-admin' assigné à l'utilisateur : {$firstUser->email}\n";
        } else {
            echo "⚠️  Aucun utilisateur trouvé. Créez un utilisateur d'abord.\n";
        }

        // ==========================================
        // CRÉATION D'UTILISATEURS DE TEST (OPTIONNEL)
        // ==========================================
        
        if (app()->environment('local', 'production')) {
            $this->createTestUsers();
        }
    }

    /**
     * Créer des utilisateurs de test pour chaque rôle
     */
    private function createTestUsers()
    {
        // Utilisateur Admin
       $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@dym.com'],
            [
                'name' => 'Super Admin DYM',
                'password' => Hash::make('password@'),
                'email_verified_at' => now(),
                'is_active' => true,
                'phone' => '+225 01 02 03 04 01',
            ]
        );
        $superAdmin->assignRole('super-admin');
        echo "✅ Super Admin créé : {$superAdmin->email}\n";

        // Utilisateur Commercial
        $commercial = User::firstOrCreate(
            ['email' => 'commercial@dym.com'],
            [
                'name' => 'Commercial DYM',
                'password' => bcrypt('password@'),
                'email_verified_at' => now(),
                'is_active' => true,
                'phone' => '+225 01 02 03 04 05',
            ]
        );
        $commercial->assignRole('commercial');

        // Utilisateur Bureau d'étude
        $bureauEtude = User::firstOrCreate(
            ['email' => 'bureau-etude@dym.com'],
            [
                'name' => 'Bureau d\'étude DYM',
                'password' => bcrypt('password@'),
                'email_verified_at' => now(),
                'is_active' => true,
                'phone' => '+225 01 02 03 04 06',
            ]
        );
        $bureauEtude->assignRole('bureau-etude');

        echo "✅ Utilisateurs de test créés (admin, commercial, bureau-etude)\n";
        echo "📧 Email/Password : [role]@dym.com / password@\n";
    }
}
