<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // ==========================================
        // CRÉATION DES RÔLES
        // ==========================================
        
        $roles = [
            'super-admin',
            'admin', 
            'commercial',
            'bureau-etude'
        ];

        foreach ($roles as $roleName) {
            Role::firstOrCreate(['name' => $roleName]);
            echo "✅ Rôle '{$roleName}' créé\n";
        }

        // ==========================================
        // CRÉATION DES UTILISATEURS AVEC RÔLES
        // ==========================================

        // 1. Utilisateur Super Admin
        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@dym.com'],
            [
                'name' => 'Super Admin DYM',
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
                'is_active' => true,
                'phone' => '+225 01 02 03 04 01',
            ]
        );
        $superAdmin->assignRole('super-admin');
        echo "✅ Super Admin créé : {$superAdmin->email}\n";

        // 2. Utilisateur Admin
        $admin = User::firstOrCreate(
            ['email' => 'admin@dym.com'],
            [
                'name' => 'Admin DYM',
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
                'is_active' => true,
                'phone' => '+225 01 02 03 04 02',
            ]
        );
        $admin->assignRole('admin');
        echo "✅ Admin créé : {$admin->email}\n";

        // 3. Utilisateur Commercial
        $commercial = User::firstOrCreate(
            ['email' => 'commercial@dym.com'],
            [
                'name' => 'Commercial DYM',
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
                'is_active' => true,
                'phone' => '+225 01 02 03 04 03',
            ]
        );
        $commercial->assignRole('commercial');
        echo "✅ Commercial créé : {$commercial->email}\n";

        // 4. Utilisateur Bureau d'étude
        $bureauEtude = User::firstOrCreate(
            ['email' => 'bureau-etude@dym.com'],
            [
                'name' => 'Bureau d\'étude DYM',
                'password' => Hash::make('password123'),
                'email_verified_at' => now(),
                'is_active' => true,
                'phone' => '+225 01 02 03 04 04',
            ]
        );
        $bureauEtude->assignRole('bureau-etude');
        echo "✅ Bureau d'étude créé : {$bureauEtude->email}\n";

        // =============================================
        // ASSIGNER SUPER-ADMIN AU PREMIER USER EXISTANT
        // =============================================
        
        $firstUser = User::where('email', '!=', 'superadmin@dym.com')
                        ->where('email', '!=', 'admin@dym.com')
                        ->where('email', '!=', 'commercial@dym.com')
                        ->where('email', '!=', 'bureau-etude@dym.com')
                        ->first();
        
        if ($firstUser) {
            // Retirer tous les rôles existants
            $firstUser->syncRoles([]);
            // Assigner le rôle super-admin
            $firstUser->assignRole('super-admin');
            echo "✅ Rôle 'super-admin' assigné à l'utilisateur existant : {$firstUser->email}\n";
        }

        // Update cache to know about the newly created roles
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        echo "\n🎉 Seeding terminé !\n";
        echo "📧 Utilisateurs créés :\n";
        echo "   - superadmin@dym.com / password123\n";
        echo "   - admin@dym.com / password123\n";
        echo "   - commercial@dym.com / password123\n";
        echo "   - bureau-etude@dym.com / password123\n";
    }
}