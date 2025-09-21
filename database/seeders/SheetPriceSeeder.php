<?php

namespace Database\Seeders;

use Carbon\Carbon;
use App\Models\Material;
use App\Models\SheetPrice;
use App\Models\SheetSize;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class SheetPriceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Prix feuilles selon format - Données actualisées
     */
    public function run(): void
    {
        // Suppression des anciennes données
        SheetPrice::truncate();

        // Récupération des matériaux
        $materials = Material::all()->keyBy('slug');
        
        // Récupération des tailles de feuilles
        $sheetSizes = SheetSize::all()->keyBy('designation');
        
        // Vérification que tous les matériaux existent
        $requiredMaterials = ['acier-noir', 'galva', 'inox-304', 'aluminium'];
        foreach ($requiredMaterials as $materialSlug) {
            if (!isset($materials[$materialSlug])) {
                $this->command->error("Erreur : Matériau '{$materialSlug}' non trouvé en base.");
                $this->command->info('Matériaux requis : ' . implode(', ', $requiredMaterials));
                return;
            }
        }

        // Vérification qu'au moins une taille existe
        if ($sheetSizes->isEmpty()) {
            $this->command->error("Erreur : Aucune taille de feuille trouvée en base.");
            $this->command->info('Veuillez d\'abord exécuter le seeder SheetSizeSeeder.');
            return;
        }

        // Utilisation de la première taille disponible (généralement 1m×2m)
        // $defaultSize = $sheetSizes->first();
        $defaultSize = SheetSize::first();
        $this->command->info("📐 Utilisation du format : {$defaultSize->designation}");
        
        // ===========================================
        // PRIX FEUILLES (FCFA HT)
        // Exactement selon le tableau fourni
        // ===========================================
        
        $prices = [
            'acier-noir' => [
                '0.8' => 11000,
                '1' => 12500,
                '1.2' => 15072,
                '1.5' => 14000,
                '1.7' => 21352,
                '2' => 20000,
                '3' => 37000,
                '4' => 65000,
                '5' => 70000,
                '6' => 85000,
                '7' => 100000,
                '8' => 100480,
                '8.9' => 128500,
                '10' => 125600,
                '12' => 150720,
                '15' => 188400
            ],
            'galva' => [
                '0.8' => 16328,
                '1' => 10435,
                '1.2' => 24492,
                '1.5' => 15509,
                '1.7' => 34697,
                '2' => 20487,
                '3' => 31449,
                '4' => 42123,
                '5' => 102050,
                '6' => 122460,
                '7' => 142870,
                '8' => 163280,
                '8.9' => 181649,
                '10' => 204100,
                '12' => 244920,
                '15' => 306150
            ],
            'inox-304' => [
                '0.8' => 31400,
                '1' => 39250,
                '1.2' => 47100,
                '1.5' => 58875,
                '1.7' => 66725,
                '2' => 78500,
                '3' => 117750,
                '4' => 157000,
                '5' => 196250,
                '6' => 235500,
                '7' => 274750,
                '8' => 314000,
                '8.9' => 349325,
                '10' => 392500,
                '12' => 471000,
                '15' => 588750
            ],
            'aluminium' => [
                '0.8' => 50240,
                '1' => 62800,
                '1.2' => 75360,
                '1.5' => 94200,
                '1.7' => 106760,
                '2' => 125600,
                '3' => 188400,
                '4' => 251200,
                '5' => 314000,
                '6' => 376800,
                '7' => 439600,
                '8' => 502400,
                '8.9' => 558920,
                '10' => 628000,
                '12' => 753600,
                '15' => 942000
            ]
        ];

        // ===========================================
        // DATES DE VALIDITÉ
        // ===========================================
        
        $validFrom = Carbon::create(2025, 6, 1); // Mise à jour Juin 2025
        $validTo = Carbon::create(2025, 12, 31); // Fin d'année 2025

        // ===========================================
        // INSERTION DES DONNÉES
        // ===========================================
        
        $totalInserted = 0;
        $priceStatistics = [
            'min' => PHP_INT_MAX,
            'max' => 0,
            'total' => 0,
            'count' => 0
        ];

        foreach ($prices as $materialSlug => $thicknessPrices) {
            $material = $materials[$materialSlug];
            
            $this->command->info("📦 Traitement du matériau : {$material->name}");
            
            foreach ($thicknessPrices as $thickness => $price) {
                // Conversion de la string en float pour la base de données
                $thicknessFloat = (float) $thickness;
                
                SheetPrice::create([
                    'material_id' => $material->id,
                    'size_id' => $defaultSize->id,
                    'thickness_mm' => $thicknessFloat,
                    'unit_price' => $price,
                    'effective_from' => $validFrom,
                    'effective_until' => $validTo,
                    'notes' => "Tarif actualisé DYM Juin 2025 - Format {$defaultSize->designation} - Table 1 référence"
                ]);
                
                // Statistiques
                $priceStatistics['min'] = min($priceStatistics['min'], $price);
                $priceStatistics['max'] = max($priceStatistics['max'], $price);
                $priceStatistics['total'] += $price;
                $priceStatistics['count']++;
                
                $totalInserted++;
                
                $this->command->info("   ✓ {$thickness}mm : " . number_format($price) . " FCFA HT");
            }
            
            $this->command->info("   → " . count($thicknessPrices) . " épaisseurs ajoutées\n");
        }

        // ===========================================
        // STATISTIQUES D'EXÉCUTION
        // ===========================================
        
        $this->command->info('✅ Seeder SheetPrice exécuté avec succès !');
        $this->command->info('');
        $this->command->info('📊 Statistiques globales :');
        $this->command->info("   • Total prix feuilles : {$totalInserted}");
        $this->command->info("   • Matériaux traités : " . count($prices));
        $this->command->info("   • Épaisseurs par matériau : 16");
        $this->command->info("   • Format utilisé : {$defaultSize->designation}");
        $this->command->info('');
        $this->command->info('💰 Analyse des prix (FCFA HT) :');
        $this->command->info("   • Prix minimum : " . number_format($priceStatistics['min']) . " FCFA HT");
        $this->command->info("   • Prix maximum : " . number_format($priceStatistics['max']) . " FCFA HT");
        $this->command->info("   • Prix moyen : " . number_format($priceStatistics['total'] / $priceStatistics['count']) . " FCFA HT");
        $this->command->info('');
        $this->command->info('📏 Épaisseurs disponibles : 0.8, 1, 1.2, 1.5, 1.7, 2, 3, 4, 5, 6, 7, 8, 8.9, 10, 12, 15 mm');
        $this->command->info("⏰ Période de validité : {$validFrom->format('d/m/Y')} → {$validTo->format('d/m/Y')}");
        
        // ===========================================
        // DÉTAILS PAR MATÉRIAU
        // ===========================================
        
        $this->command->info('');
        $this->command->info('🔍 Détails par matériau :');
        
        foreach ($prices as $materialSlug => $thicknessPrices) {
            $material = $materials[$materialSlug];
            $minPrice = min($thicknessPrices);
            $maxPrice = max($thicknessPrices);
            
            $this->command->info("   • {$material->name} :");
            $this->command->info("     - Plage de prix : " . number_format($minPrice) . " → " . number_format($maxPrice) . " FCFA HT");
            $this->command->info("     - Nombre d'épaisseurs : " . count($thicknessPrices));
        }

        // ===========================================
        // VALIDATION DES DONNÉES
        // ===========================================
        
        $this->validateInsertedData();
    }

    /**
     * Validation des données insérées
     */
    private function validateInsertedData(): void
    {
        $this->command->info('');
        $this->command->info('🔍 Validation des données...');
        
        // Vérification du nombre total d'enregistrements
        $totalRecords = SheetPrice::count();
        $expectedRecords = 16 * 4; // 16 épaisseurs × 4 matériaux
        
        if ($totalRecords === $expectedRecords) {
            $this->command->info("✅ Nombre d'enregistrements correct : {$totalRecords}/{$expectedRecords}");
        } else {
            $this->command->error("❌ Nombre d'enregistrements incorrect : {$totalRecords}/{$expectedRecords}");
        }
        
        // Vérification des épaisseurs
        $expectedThicknesses = [0.8, 1.0, 1.2, 1.5, 1.7, 2.0, 3.0, 4.0, 5.0, 6.0, 7.0, 8.0, 8.9, 10.0, 12.0, 15.0];
        $actualThicknesses = SheetPrice::distinct('thickness_mm')
            ->orderBy('thickness_mm')
            ->pluck('thickness_mm')
            ->map(function($value) {
                return (float) $value;
            })
            ->toArray();
        
        sort($expectedThicknesses);
        sort($actualThicknesses);
        
        if ($actualThicknesses === $expectedThicknesses) {
            $this->command->info('✅ Toutes les épaisseurs sont présentes');
        } else {
            $this->command->error('❌ Épaisseurs manquantes détectées');
            $missing = array_diff($expectedThicknesses, $actualThicknesses);
            $extra = array_diff($actualThicknesses, $expectedThicknesses);
            if (!empty($missing)) {
                $this->command->error('   Manquantes : ' . implode(', ', $missing));
            }
            if (!empty($extra)) {
                $this->command->error('   En trop : ' . implode(', ', $extra));
            }
            $this->command->info('   Attendues : ' . implode(', ', $expectedThicknesses));
            $this->command->info('   Trouvées : ' . implode(', ', $actualThicknesses));
        }
        
        // Vérification des prix (aucun prix à zéro)
        $zeroPrices = SheetPrice::where('unit_price', 0)->count();
        if ($zeroPrices === 0) {
            $this->command->info('✅ Aucun prix à zéro détecté');
        } else {
            $this->command->error("❌ {$zeroPrices} prix à zéro détectés");
        }

        // Vérification des relations
        $recordsWithoutMaterial = SheetPrice::whereDoesntHave('material')->count();
        $recordsWithoutSize = SheetPrice::whereDoesntHave('sheetSize')->count();
        
        if ($recordsWithoutMaterial === 0 && $recordsWithoutSize === 0) {
            $this->command->info('✅ Toutes les relations sont correctes');
        } else {
            if ($recordsWithoutMaterial > 0) {
                $this->command->error("❌ {$recordsWithoutMaterial} enregistrements sans matériau");
            }
            if ($recordsWithoutSize > 0) {
                $this->command->error("❌ {$recordsWithoutSize} enregistrements sans taille");
            }
        }
        
        $this->command->info('✅ Validation terminée avec succès !');
    }
}