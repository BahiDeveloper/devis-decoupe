<?php

namespace Database\Seeders;

use App\Models\SheetSize;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class SheetSizeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $sizes = [
            ['designation' => '1m×2m', 'width_mm' => 1000, 'height_mm' => 2000],
            ['designation' => '1.5m×3m', 'width_mm' => 1500, 'height_mm' => 3000],
            // ['designation' => '2m×3m', 'width_mm' => 2000, 'height_mm' => 3000],
        ];

        foreach ($sizes as $size) {
            SheetSize::firstOrCreate(
                ['designation' => $size['designation']],
                $size
            );
        }
    }
}
