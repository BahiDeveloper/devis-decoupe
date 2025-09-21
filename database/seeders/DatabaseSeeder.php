<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Database\Seeders\CuttingFeeSeeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);
        $this->call([
            // SystemSettingsSeeder::class,
            MaterialSeeder::class,
            PreparationFeeSeeder::class,
            SheetSizeSeeder::class,
            SheetPriceSeeder::class,
            CuttingFeeSeeder::class,
            AllRoleSeeder::class,
            PermissionSeeder::class,
            // AssignSuperAdminSeeder::class,
            // RolesAndPermissionsSeeder::class,
            // ClientSeeder::class,
            // QuoteSeeder::class,
            // QuoteLineSeeder::class,
            // DxfFileSeeder::class,
            // QuoteHistorySeeder::class,
            
        ]);
    }
}
