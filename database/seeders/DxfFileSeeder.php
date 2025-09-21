<?php

namespace Database\Seeders;

use Carbon\Carbon;
use App\Models\Quote;
use App\Models\DxfFile;
use Illuminate\Database\Seeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class DxfFileSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $quotes = Quote::all();
        
        $dxfFiles = [
            [
                'quote_id' => $quotes->where('quote_number', 'DV-2025-0001')->first()->id,
                'filename' => 'sodeci_plaques_v2.dxf',
                'original_name' => 'SODECI_Plaques_Signalétiques_v2.dxf',
                'file_path' => 'dxf/2025/01/sodeci_plaques_v2.dxf',
                'file_size' => 248576,
                'file_hash' => hash('sha256', 'sodeci_plaques_content'),
                'laser_time_seconds' => 3840,
                'status' => 'processed',
                'uploaded_by' => 3, // Opérateur
                'processed_by' => 3,
                'uploaded_at' => Carbon::now()->subDays(12),
                'processed_at' => Carbon::now()->subDays(11),
                'processing_notes' => 'Optimisation imbrication réalisée - Gain 15% temps laser'
            ],
            [
                'quote_id' => $quotes->where('quote_number', 'DV-2025-0004')->first()->id,
                'filename' => 'orange_supports_final.dxf',
                'original_name' => 'ORANGE_Supports_Antennes_Final.dxf',
                'file_path' => 'dxf/2025/01/orange_supports_final.dxf',
                'file_size' => 156890,
                'file_hash' => hash('sha256', 'orange_supports_content'),
                'laser_time_seconds' => 2760,
                'status' => 'processed',
                'uploaded_by' => 3,
                'processed_by' => 4, // Technicien
                'uploaded_at' => Carbon::now()->subDays(19),
                'processed_at' => Carbon::now()->subDays(18),
                'processing_notes' => 'Fichier conforme - Aucun ajustement nécessaire'
            ],
            [
                'quote_id' => $quotes->where('quote_number', 'DV-2025-0003')->first()->id,
                'filename' => 'nestle_cuisine_temp.dxf',
                'original_name' => 'NESTLE_Plans_Cuisine_Industrielle.dxf',
                'file_path' => 'dxf/2025/01/nestle_cuisine_temp.dxf',
                'file_size' => 567123,
                'file_hash' => hash('sha256', 'nestle_cuisine_content'),
                'laser_time_seconds' => null,
                'status' => 'processing',
                'uploaded_by' => 2, // Commercial
                'processed_by' => null,
                'uploaded_at' => Carbon::now()->subDays(2),
                'processed_at' => null,
                'processing_notes' => 'Vectorisation en cours - Fichier complexe avec nombreux détails'
            ]
        ];

        foreach ($dxfFiles as $fileData) {
            DxfFile::create($fileData);
        }
    }
}
