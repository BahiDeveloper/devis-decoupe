<?php

namespace Database\Seeders;

use App\Models\PreparationFee;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class PreparationFeeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $fees = [
            [
                'level' => 'Fichier prêt',
                'display_name' => 'Fichier prêt à utiliser',
                'fee_amount' => 0,
                'description' => 'Fichier DXF optimisé et validé, prêt pour la découpe sans modification',
                // 'typical_duration_minutes' => 0,
                'sort_order' => 1,
                'active' => true
            ],
            [
                'level' => 'Ajustements / Imbrication',
                'display_name' => 'Ajustements / Imbrication',
                'fee_amount' => 10000,
                'description' => 'Optimisation de l\'imbrication, ajustements mineurs du fichier DXF',
                // 'typical_duration_minutes' => 30,
                'sort_order' => 2,
                'active' => true
            ],
            [
                'level' => 'Vectorisation complexe ',
                'display_name' => 'Vectorisation complexe',
                'fee_amount' => 15000,
                'description' => 'Conversion complète, redessins, vectorisation à partir d\'images ou plans',
                // 'typical_duration_minutes' => 90,
                'sort_order' => 3,
                'active' => true
            ]
        ];

        foreach ($fees as $fee) {
            PreparationFee::create($fee);
        }
    }
}
