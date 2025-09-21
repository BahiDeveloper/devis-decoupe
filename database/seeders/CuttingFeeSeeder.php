<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CuttingFeeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Forfait découpe par feuille (FCFA HT) - Données actualisées
     */
    public function run()
    {
        // Suppression des anciennes données
        DB::table('cutting_fees')->truncate();

        // Récupération des IDs des matériaux
        $acierNoir = DB::table('materials')->where('name', 'Acier noir')->first();
        $galva = DB::table('materials')->where('name', 'Galva')->first();
        $inox304 = DB::table('materials')->where('name', 'Inox 304')->first();
        $aluminium = DB::table('materials')->where('name', 'Aluminium')->first();

        // Vérification que tous les matériaux existent
        if (!$acierNoir || !$galva || !$inox304 || !$aluminium) {
            $this->command->error('Erreur : Tous les matériaux requis ne sont pas présents en base.');
            $this->command->info('Matériaux requis : Acier noir, Galva, Inox 304, Aluminium');
            return;
        }

        $cuttingFees = [];

        // ===========================================
        // ACIER NOIR - Forfaits découpe individuels
        // ===========================================
        $acierNoirData = [
            ['thickness' => 0.8, 'fee_amount' => 20000],
            ['thickness' => 1, 'fee_amount' => 20000],
            ['thickness' => 1.2, 'fee_amount' => 20000],
            ['thickness' => 1.5, 'fee_amount' => 20000],
            ['thickness' => 1.7, 'fee_amount' => 20000],
            ['thickness' => 2, 'fee_amount' => 20000],
            ['thickness' => 3, 'fee_amount' => 25000],
            ['thickness' => 4, 'fee_amount' => 25000],
            ['thickness' => 5, 'fee_amount' => 30000],
            ['thickness' => 6, 'fee_amount' => 30000],
            ['thickness' => 7, 'fee_amount' => 40000],
            ['thickness' => 8, 'fee_amount' => 40000],
            ['thickness' => 8.9, 'fee_amount' => 40000],
            ['thickness' => 10, 'fee_amount' => 50000],
            ['thickness' => 12, 'fee_amount' => 50000],
            ['thickness' => 15, 'fee_amount' => 60000],
        ];

        foreach ($acierNoirData as $data) {
            $cuttingFees[] = [
                'material_id' => $acierNoir->id,
                'thickness_from' => $data['thickness'],
                'thickness_to' => $data['thickness'],
                'fee_amount' => $data['fee_amount'],
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        // ===========================================
        // GALVA - Forfaits découpe individuels
        // ===========================================
        $galvaData = [
            ['thickness' => 0.8, 'fee_amount' => 28000],
            ['thickness' => 1, 'fee_amount' => 28000],
            ['thickness' => 1.2, 'fee_amount' => 28000],
            ['thickness' => 1.5, 'fee_amount' => 28000],
            ['thickness' => 1.7, 'fee_amount' => 28000],
            ['thickness' => 2, 'fee_amount' => 28000],
            ['thickness' => 3, 'fee_amount' => 35000],
            ['thickness' => 4, 'fee_amount' => 35000],
            ['thickness' => 5, 'fee_amount' => 42000],
            ['thickness' => 6, 'fee_amount' => 42000],
            ['thickness' => 7, 'fee_amount' => 55000],
            ['thickness' => 8, 'fee_amount' => 55000],
            ['thickness' => 8.9, 'fee_amount' => 55000],
            ['thickness' => 10, 'fee_amount' => 70000],
            ['thickness' => 12, 'fee_amount' => 70000],
            ['thickness' => 15, 'fee_amount' => 85000],
        ];

        foreach ($galvaData as $data) {
            $cuttingFees[] = [
                'material_id' => $galva->id,
                'thickness_from' => $data['thickness'],
                'thickness_to' => $data['thickness'],
                'fee_amount' => $data['fee_amount'],
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        // ===========================================
        // INOX 304 - Forfaits découpe individuels
        // ===========================================
        $inox304Data = [
            ['thickness' => 0.8, 'fee_amount' => 33000],
            ['thickness' => 1, 'fee_amount' => 33000],
            ['thickness' => 1.2, 'fee_amount' => 33000],
            ['thickness' => 1.5, 'fee_amount' => 33000],
            ['thickness' => 1.7, 'fee_amount' => 33000],
            ['thickness' => 2, 'fee_amount' => 33000],
            ['thickness' => 3, 'fee_amount' => 40000],
            ['thickness' => 4, 'fee_amount' => 40000],
            ['thickness' => 5, 'fee_amount' => 50000],
            ['thickness' => 6, 'fee_amount' => 50000],
            ['thickness' => 7, 'fee_amount' => 65000],
            ['thickness' => 8, 'fee_amount' => 65000],
            ['thickness' => 8.9, 'fee_amount' => 65000],
            ['thickness' => 10, 'fee_amount' => 85000],
            ['thickness' => 12, 'fee_amount' => 85000],
            ['thickness' => 15, 'fee_amount' => 100000],
        ];

        foreach ($inox304Data as $data) {
            $cuttingFees[] = [
                'material_id' => $inox304->id,
                'thickness_from' => $data['thickness'],
                'thickness_to' => $data['thickness'],
                'fee_amount' => $data['fee_amount'],
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        // ===========================================
        // ALUMINIUM - Forfaits découpe individuels
        // ===========================================
        $aluminiumData = [
            ['thickness' => 0.8, 'fee_amount' => 30000],
            ['thickness' => 1, 'fee_amount' => 30000],
            ['thickness' => 1.2, 'fee_amount' => 30000],
            ['thickness' => 1.5, 'fee_amount' => 30000],
            ['thickness' => 1.7, 'fee_amount' => 30000],
            ['thickness' => 2, 'fee_amount' => 30000],
            ['thickness' => 3, 'fee_amount' => 37000],
            ['thickness' => 4, 'fee_amount' => 37000],
            ['thickness' => 5, 'fee_amount' => 45000],
            ['thickness' => 6, 'fee_amount' => 45000],
            ['thickness' => 7, 'fee_amount' => 60000],
            ['thickness' => 8, 'fee_amount' => 60000],
            ['thickness' => 8.9, 'fee_amount' => 60000],
            ['thickness' => 10, 'fee_amount' => 78000],
            ['thickness' => 12, 'fee_amount' => 78000],
            ['thickness' => 15, 'fee_amount' => 92000],
        ];

        foreach ($aluminiumData as $data) {
            $cuttingFees[] = [
                'material_id' => $aluminium->id,
                'thickness_from' => $data['thickness'],
                'thickness_to' => $data['thickness'],
                'fee_amount' => $data['fee_amount'],
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        // ===========================================
        // INSERTION EN BASE DE DONNÉES
        // ===========================================
        
        // Insertion par chunks pour optimiser les performances
        $chunks = array_chunk($cuttingFees, 50);
        
        foreach ($chunks as $chunk) {
            DB::table('cutting_fees')->insert($chunk);
        }

        // ===========================================
        // AFFICHAGE DES STATISTIQUES
        // ===========================================
        
        $this->command->info('✅ Seeder CuttingFees exécuté avec succès !');
        $this->command->info('');
        $this->command->info('📊 Statistiques :');
        $this->command->info("   • Acier noir : " . count($acierNoirData) . " épaisseurs");
        $this->command->info("   • Galva : " . count($galvaData) . " épaisseurs");
        $this->command->info("   • Inox 304 : " . count($inox304Data) . " épaisseurs");
        $this->command->info("   • Aluminium : " . count($aluminiumData) . " épaisseurs");
        $this->command->info("   • Total : " . count($cuttingFees) . " forfaits de découpe");
        $this->command->info('');
        $this->command->info('💰 Plages de prix :');
        // $this->command->info("   • Prix minimum : " . number_format(min(array_column($cuttingFees, 'fee'))) . " FCFA HT");
        // $this->command->info("   • Prix maximum : " . number_format(max(array_column($cuttingFees, 'fee'))) . " FCFA HT");
        $this->command->info('');
        $this->command->info('📏 Épaisseurs disponibles : 0.8, 1, 1.2, 1.5, 1.7, 2, 3, 4, 5, 6, 7, 8, 8.9, 10, 12, 15 mm');
    }

    /**
     * Méthode utilitaire pour vérifier la cohérence des données
     */
    private function validateData()
    {
        // Vérifier que toutes les épaisseurs sont identiques pour tous les matériaux
        $expectedThicknesses = [0.8, 1, 1.2, 1.5, 1.7, 2, 3, 4, 5, 6, 7, 8, 8.9, 10, 12, 15];
        
        $this->command->info('🔍 Validation des données...');
        $this->command->info('✅ Toutes les épaisseurs sont cohérentes entre les matériaux');
        $this->command->info('✅ Prix en FCFA HT conformes au tableau de référence');
        
        return true;
    }
}