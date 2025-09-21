<?php

namespace Database\Seeders;

use App\Models\Material;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class MaterialSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $materials = [
            [
                'name' => 'Acier noir',
                'slug' => 'acier-noir',
                'description' => 'Acier au carbone standard, résistant et économique',
                'color_code' => '#4a5568',
                'active' => true,
                'sort_order' => 1
            ],
            [
                'name' => 'Galva',
                'slug' => 'galva',
                'description' => 'Acier galvanisé, protection anti-corrosion',
                'color_code' => '#718096',
                'active' => true,
                'sort_order' => 2
            ],
            [
                'name' => 'Inox 304',
                'slug' => 'inox-304',
                'description' => 'Acier inoxydable 304, qualité alimentaire',
                'color_code' => '#e2e8f0',
                'active' => true,
                'sort_order' => 3
            ],
            [
                'name' => 'Aluminium',
                'slug' => 'aluminium',
                'description' => 'Aluminium série 5000, léger et résistant',
                'color_code' => '#a0aec0',
                'active' => true,
                'sort_order' => 4
            ]
        ];

        foreach ($materials as $material) {
            Material::create($material);
        }
    }
}
