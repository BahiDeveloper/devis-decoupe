<?php

namespace Database\Seeders;

use Carbon\Carbon;
use App\Models\Quote;
use App\Models\QuoteHistory;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class QuoteHistorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $quotes = Quote::all();
        
        // Historique pour DV-2025-0001
        $quote1 = $quotes->where('quote_number', 'DV-2025-0001')->first();
        
        QuoteHistory::create([
            'quote_id' => $quote1->id,
            'user_id' => 2,
            'action' => 'created',
            'old_values' => null,
            'new_values' => json_encode(['status' => 'brouillon', 'total_ht' => 0]),
            'description' => 'Création du devis pour SODECI',
            'created_at' => Carbon::now()->subDays(15)
        ]);

        QuoteHistory::create([
            'quote_id' => $quote1->id,
            'user_id' => 2,
            'action' => 'updated',
            'old_values' => json_encode(['status' => 'brouillon']),
            'new_values' => json_encode(['status' => 'provisoire', 'total_ht' => 862435]),
            'description' => 'Ajout des lignes de devis - Passage en provisoire',
            'created_at' => Carbon::now()->subDays(14)
        ]);

        QuoteHistory::create([
            'quote_id' => $quote1->id,
            'user_id' => 3,
            'action' => 'dxf_uploaded',
            'old_values' => null,
            'new_values' => json_encode(['dxf_file' => 'sodeci_plaques_v2.dxf']),
            'description' => 'Upload fichier DXF par l\'opérateur',
            'created_at' => Carbon::now()->subDays(12)
        ]);

        QuoteHistory::create([
            'quote_id' => $quote1->id,
            'user_id' => 3,
            'action' => 'laser_time_updated',
            'old_values' => json_encode(['laser_time_seconds' => null, 'total_ht' => 862435]),
            'new_values' => json_encode(['laser_time_seconds' => 3840, 'total_ht' => 487400]),
            'description' => 'Temps laser calculé - Devis finalisé',
            'created_at' => Carbon::now()->subDays(11)
        ]);

        QuoteHistory::create([
            'quote_id' => $quote1->id,
            'user_id' => 2,
            'action' => 'status_changed',
            'old_values' => json_encode(['status' => 'en_attente_temps']),
            'new_values' => json_encode(['status' => 'definitif']),
            'description' => 'Validation finale du devis',
            'created_at' => Carbon::now()->subDays(10)
        ]);

        // Historique pour DV-2025-0002
        $quote2 = $quotes->where('quote_number', 'DV-2025-0002')->first();
        
        QuoteHistory::create([
            'quote_id' => $quote2->id,
            'user_id' => 2,
            'action' => 'created',
            'old_values' => null,
            'new_values' => json_encode(['status' => 'brouillon', 'client_provides_sheets' => true]),
            'description' => 'Création devis mode "Client fournit feuilles"',
            'created_at' => Carbon::now()->subDays(5)
        ]);

        QuoteHistory::create([
            'quote_id' => $quote2->id,
            'user_id' => 2,
            'action' => 'updated',
            'old_values' => json_encode(['status' => 'brouillon']),
            'new_values' => json_encode(['status' => 'provisoire', 'total_ht' => 156000]),
            'description' => 'Configuration terminée - En attente DXF client',
            'created_at' => Carbon::now()->subDays(2)
        ]);

        // Historique pour DV-2025-0004 (Accepté)
        $quote4 = $quotes->where('quote_number', 'DV-2025-0004')->first();
        
        QuoteHistory::create([
            'quote_id' => $quote4->id,
            'user_id' => 1,
            'action' => 'status_changed',
            'old_values' => json_encode(['status' => 'definitif']),
            'new_values' => json_encode(['status' => 'accepte']),
            'description' => 'Acceptation client confirmée par email',
            'created_at' => Carbon::now()->subDays(18)
        ]);
    }
}
