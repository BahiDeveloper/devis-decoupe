<?php

namespace Database\Seeders;

use App\Models\Quote;
use App\Models\Material;
use App\Models\QuoteLine;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class QuoteLineSeeder extends Seeder
{
    public function run(): void
    {
        $quotes = Quote::all();
        $materials = Material::all()->keyBy('slug');
        
        // Lignes pour DV-2025-0001 (SODECI - Plaques signalétiques)
        $quote1 = $quotes->where('quote_number', 'DV-2025-0001')->first();
        QuoteLine::create([
            'quote_id' => $quote1->id,
            'line_type' => 'sheet_and_cutting',
            'material_id' => $materials['acier-noir']->id,
            'thickness_mm' => 3,
            'quantity' => 10,
            'unit_price' => 37000,
            'cutting_fee' => 25000,
            'line_total' => 620000,
            'include_sheet_price' => true,
            'description' => 'Plaques signalétiques 300x200mm',
            'laser_time_seconds' => 240
        ]);
        
        QuoteLine::create([
            'quote_id' => $quote1->id,
            'line_type' => 'sheet_and_cutting', 
            'material_id' => $materials['galva']->id,
            'thickness_mm' => 2,
            'quantity' => 5,
            'unit_price' => 20487,
            'cutting_fee' => 28000,
            'line_total' => 242435,
            'include_sheet_price' => true,
            'description' => 'Supports muraux galvanisés',
            'laser_time_seconds' => 180
        ]);

        // Lignes pour DV-2025-0002 (CIE - Supports électriques)
        $quote2 = $quotes->where('quote_number', 'DV-2025-0002')->first();
        QuoteLine::create([
            'quote_id' => $quote2->id,
            'line_type' => 'cutting_only',
            'material_id' => $materials['galva']->id,
            'thickness_mm' => 4,
            'quantity' => 8,
            'unit_price' => 0,
            'cutting_fee' => 35000,
            'line_total' => 280000,
            'include_sheet_price' => false,
            'description' => 'Supports électriques - Feuilles CIE',
            'laser_time_seconds' => null
        ]);

        // Lignes pour DV-2025-0003 (NESTLÉ - Équipements cuisine)
        $quote3 = $quotes->where('quote_number', 'DV-2025-0003')->first();
        QuoteLine::create([
            'quote_id' => $quote3->id,
            'line_type' => 'sheet_and_cutting',
            'material_id' => $materials['inox-304']->id,
            'thickness_mm' => 2,
            'quantity' => 6,
            'unit_price' => 78500,
            'cutting_fee' => 33000,
            'line_total' => 669000,
            'include_sheet_price' => true,
            'description' => 'Plans de travail inox alimentaire',
            'laser_time_seconds' => null
        ]);

        QuoteLine::create([
            'quote_id' => $quote3->id,
            'line_type' => 'sheet_and_cutting',
            'material_id' => $materials['inox-304']->id,
            'thickness_mm' => 1.5,
            'quantity' => 3,
            'unit_price' => 58875,
            'cutting_fee' => 33000,
            'line_total' => 275625,
            'include_sheet_price' => true,
            'description' => 'Dosserets et étagères',
            'laser_time_seconds' => null
        ]);

        // Lignes pour DV-2025-0004 (ORANGE - Supports antennes)
        $quote4 = $quotes->where('quote_number', 'DV-2025-0004')->first();
        QuoteLine::create([
            'quote_id' => $quote4->id,
            'line_type' => 'sheet_and_cutting',
            'material_id' => $materials['aluminium']->id,
            'thickness_mm' => 5,
            'quantity' => 4,
            'unit_price' => 314000,
            'cutting_fee' => 45000,
            'line_total' => 1436000,
            'include_sheet_price' => true,
            'description' => 'Supports antennes légères',
            'laser_time_seconds' => 420
        ]);
    }

}
