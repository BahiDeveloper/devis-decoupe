<?php

namespace Database\Seeders;

use Carbon\Carbon;
use App\Models\Quote;
use App\Models\Client;
use App\Models\PreparationFee;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class QuoteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $clients = Client::all();
        $prepFees = PreparationFee::all();
        
        $quotes = [
            [
                'quote_number' => 'DV-2025-0001',
                'client_id' => $clients->where('client_code', 'CLI-001')->first()->id,
                'status' => 'definitif',
                'client_provides_sheets' => false,
                'total_ht' => 487400,
                'total_ttc' => 575132,
                'preparation_fee_id' => $prepFees->where('level', 'adjustment')->first()->id,
                'laser_time_seconds' => 3840,
                'notes' => 'Plaques signalétiques pour stations de pompage',
                'valid_until' => Carbon::now()->addDays(30),
                'user_id' => 2, // Commercial
                'created_at' => Carbon::now()->subDays(15),
                'updated_at' => Carbon::now()->subDays(10)
            ],
            [
                'quote_number' => 'DV-2025-0002',
                'client_id' => $clients->where('client_code', 'CLI-002')->first()->id,
                'status' => 'provisoire',
                'client_provides_sheets' => true,
                'total_ht' => 156000,
                'total_ttc' => 184080,
                'preparation_fee_id' => $prepFees->where('level', 'ready')->first()->id,
                'laser_time_seconds' => null,
                'notes' => 'Supports électriques - Feuilles galva fournies par CIE',
                'valid_until' => Carbon::now()->addDays(25),
                'user_id' => 2,
                'created_at' => Carbon::now()->subDays(5),
                'updated_at' => Carbon::now()->subDays(2)
            ],
            [
                'quote_number' => 'DV-2025-0003',
                'client_id' => $clients->where('client_code', 'CLI-004')->first()->id,
                'status' => 'en_attente_dxf',
                'client_provides_sheets' => false,
                'total_ht' => 892500,
                'total_ttc' => 1053150,
                'preparation_fee_id' => $prepFees->where('level', 'vectorization')->first()->id,
                'laser_time_seconds' => null,
                'notes' => 'Équipements cuisine industrielle - Inox 304 alimentaire',
                'valid_until' => Carbon::now()->addDays(20),
                'user_id' => 2,
                'created_at' => Carbon::now()->subDays(3),
                'updated_at' => Carbon::now()->subDays(1)
            ],
            [
                'quote_number' => 'DV-2025-0004',
                'client_id' => $clients->where('client_code', 'CLI-003')->first()->id,
                'status' => 'accepte',
                'client_provides_sheets' => false,
                'total_ht' => 324800,
                'total_ttc' => 383264,
                'preparation_fee_id' => $prepFees->where('level', 'adjustment')->first()->id,
                'laser_time_seconds' => 2760,
                'notes' => 'Supports antennes et mobilier télécoms',
                'valid_until' => Carbon::now()->addDays(15),
                'user_id' => 2,
                'created_at' => Carbon::now()->subDays(20),
                'updated_at' => Carbon::now()->subDays(18)
            ],
            [
                'quote_number' => 'DV-2025-0005',
                'client_id' => $clients->where('client_code', 'CLI-006')->first()->id,
                'status' => 'brouillon',
                'client_provides_sheets' => false,
                'total_ht' => 0,
                'total_ttc' => 0,
                'preparation_fee_id' => null,
                'laser_time_seconds' => null,
                'notes' => 'Pièces containers - En cours de définition',
                'valid_until' => Carbon::now()->addDays(30),
                'user_id' => 2,
                'created_at' => Carbon::now()->subHours(6),
                'updated_at' => Carbon::now()->subHours(2)
            ]
        ];

        foreach ($quotes as $quoteData) {
            Quote::create($quoteData);
        }
    }
}
