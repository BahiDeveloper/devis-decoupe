<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Créer les rôles et permissions pour DYM Manufacture
     * Basé sur le cahier des charges
     */
    public function run()
    {
        // ==========================================
        // CRÉATION DES PERMISSIONS PAR MODULE
        // ==========================================
        
        $permissions = [
            // Permissions Devis
            'quotes.view',
            'quotes.create', 
            'quotes.edit',
            'quotes.delete',
            'quotes.send',
            'quotes.accept',
            'quotes.refuse',
            'quotes.finalize',
            
            // Permissions Clients
            'clients.view',
            'clients.create',
            'clients.edit', 
            'clients.delete',
            
            // Permissions Tarification
            'pricing.view',
            'pricing.edit',
            'materials.view',
            'materials.create',
            'materials.edit',
            'materials.delete',
            
            // Permissions Fichiers DXF
            'dxf.view',
            'dxf.upload',
            'dxf.process',
            'dxf.delete',
            
            // Permissions Rapports
            'reports.view',
            'reports.export',
            
            // Permissions Paramètres
            'settings.view',
            'settings.manage',
            
            // Permissions Audit
            'audit.view',
            
            // Permissions API
            'api.laser-time.import',
        ];

        // Créer toutes les permissions
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        echo "✅ " . count($permissions) . " permissions créées\n";

        // ==========================================
        // CRÉATION DES RÔLES SELON CAHIER DES CHARGES
        // ==========================================
        
        // 1. RÔLE ADMIN - Accès complet
        $adminRole = Role::firstOrCreate(['name' => 'super-admin']);
        $adminRole->givePermissionTo(Permission::all());
        
        // 2. RÔLE COMMERCIAL - Gestion devis et clients
        $commercialRole = Role::firstOrCreate(['name' => 'commercial']);
        // $commercialRole->givePermissionTo([
        //     'quotes.view',
        //     'quotes.create',
        //     'quotes.edit', 
        //     'quotes.send',
        //     'quotes.accept',
        //     'quotes.refuse',
        //     'clients.view',
        //     'clients.create',
        //     'clients.edit',
        //     'pricing.view',
        //     'reports.view',
        //     'dxf.view',
        // ]);
        
        // 3. RÔLE OPÉRATEUR - Import temps laser et DXF
        $operatorRole = Role::firstOrCreate(['name' => 'bureau-etude']);
        // $operatorRole->givePermissionTo([
        //     'quotes.view',
        //     'quotes.finalize',
        //     'dxf.view',
        //     'dxf.upload',
        //     'dxf.process',
        //     'api.laser-time.import',
        //     'pricing.view',
        // ]);
        
        // 4. RÔLE MANAGER - Gestion tarifs + supervision
        $managerRole = Role::firstOrCreate(['name' => 'manager']);
        // $managerRole->givePermissionTo([
        //     'quotes.view',
        //     'quotes.create',
        //     'quotes.edit',
        //     'quotes.send',
        //     'quotes.accept',
        //     'quotes.refuse',
        //     'quotes.finalize',
        //     'clients.view',
        //     'clients.create', 
        //     'clients.edit',
        //     'pricing.view',
        //     'pricing.edit',
        //     'materials.view',
        //     'materials.create',
        //     'materials.edit',
        //     'reports.view',
        //     'reports.export',
        //     'dxf.view',
        //     'dxf.upload',
        //     'audit.view',
        // ]);

        echo "✅ 4 rôles créés : super-admin, admin\n";

        // ==========================================
        // ASSIGNATION RÔLE ADMIN AU PREMIER USER
        // ==========================================
        
        $firstUser = User::first();
        if ($firstUser) {
            // Retirer tous les rôles existants
            $firstUser->syncRoles([]);
            
            // Assigner le rôle admin (Spatie + colonne role)
            $firstUser->assignRole('super-admin');
            // $firstUser->update(['role' => 'admin', 'is_active' => true]);
            
            echo "✅ Rôle 'Supera' assigné à l'utilisateur : {$firstUser->email}\n";
        } else {
            echo "⚠️  Aucun utilisateur trouvé. Créez un utilisateur d'abord.\n";
        }

        // ==========================================
        // CRÉATION D'UTILISATEURS DE TEST (OPTIONNEL)
        // ==========================================
        
        if (app()->environment('local')) {
            $this->createTestUsers();
        }
    }

    /**
     * Créer des utilisateurs de test pour chaque rôle
     */
    private function createTestUsers()
    {
        // Utilisateur Commercial
        $commercial = User::firstOrCreate(
            ['email' => 'commercial@dym.com'],
            [
                'name' => 'Commercial DYM',
                'password' => bcrypt('password123'),
                'email_verified_at' => now(),
                // 'role' => 'commercial',
                'is_active' => true,
                'phone' => '+225 01 02 03 04 05',
            ]
        );
        $commercial->assignRole('commercial');

        // Utilisateur Opérateur  
        $operator = User::firstOrCreate(
            ['email' => 'operator@dym.com'],
            [
                'name' => 'Opérateur DYM',
                'password' => bcrypt('password123'),
                'email_verified_at' => now(),
                // 'role' => 'operator',
                'is_active' => true,
                'phone' => '+225 01 02 03 04 06',
            ]
        );
        $operator->assignRole('operator');

        // Utilisateur Manager
        $manager = User::firstOrCreate(
            ['email' => 'manager@dym.com'],
            [
                'name' => 'Manager DYM', 
                'password' => bcrypt('password123'),
                'email_verified_at' => now(),
                // 'role' => 'manager',
                'is_active' => true,
                'phone' => '+225 01 02 03 04 07',
            ]
        );
        $manager->assignRole('manager');

        echo "✅ Utilisateurs de test créés (commercial, operator, manager)\n";
        echo "📧 Email/Password : [role]@dym.com / password123\n";
    }
}