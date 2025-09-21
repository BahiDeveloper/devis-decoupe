<?php

namespace App\Exports;

use App\Models\Material;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Color;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Export des matériaux vers Excel/CSV
 * 
 * Fichier : app/Exports/MaterialsExport.php
 * 
 * Installation requise :
 * composer require maatwebsite/excel
 * 
 * Usage :
 * return Excel::download(new MaterialsExport($filters), 'materiaux.xlsx');
 */
// class MaterialsExport implements 
//     // FromCollection, 
//     // WithHeadings, 
//     // WithMapping, 
//     // WithStyles, 
//     // WithColumnWidths,
//     // WithTitle,
//     // ShouldAutoSize
// {
class MaterialsExport{
    protected $filters;
    protected $includeStats;

    /**
     * Constructeur
     * 
     * @param array $filters Filtres à appliquer
     * @param bool $includeStats Inclure les statistiques d'usage
     */
    public function __construct(array $filters = [], bool $includeStats = true)
    {
        $this->filters = $filters;
        $this->includeStats = $includeStats;
    }

    /**
     * Collection des données à exporter
     * 
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        $query = Material::query();

        // Charge les relations pour les statistiques
        if ($this->includeStats) {
            $query->withCount(['sheetPrices', 'cuttingFees', 'quoteLines']);
        }

        // Applique les filtres
        $this->applyFilters($query);

        // Ordre d'affichage
        $query->ordered();

        return $query->get();
    }

    /**
     * En-têtes des colonnes
     * 
     * @return array
     */
    public function headings(): array
    {
        $headings = [
            'ID',
            'Nom du matériau',
            'Slug',
            'Description',
            'Code couleur',
            'Statut',
            'Ordre d\'affichage',
            'Créé le',
            'Modifié le'
        ];

        // Ajoute les colonnes de statistiques si demandées
        if ($this->includeStats) {
            $headings = array_merge($headings, [
                'Prix feuilles',
                'Forfaits découpe',
                'Utilisé en devis',
                'Tarification complète'
            ]);
        }

        return $headings;
    }

    /**
     * Mappage des données pour chaque ligne
     * 
     * @param Material $material
     * @return array
     */
    public function map($material): array
    {
        $row = [
            $material->id,
            $material->name,
            $material->slug,
            $material->description ?? '',
            $material->color_code,
            $material->active ? 'Actif' : 'Inactif',
            $material->sort_order,
            $material->created_at?->format('d/m/Y H:i'),
            $material->updated_at?->format('d/m/Y H:i')
        ];

        // Ajoute les statistiques si demandées
        if ($this->includeStats) {
            $row = array_merge($row, [
                $material->sheet_prices_count ?? 0,
                $material->cutting_fees_count ?? 0,
                $material->quote_lines_count ?? 0,
                ($material->sheet_prices_count > 0 && $material->cutting_fees_count > 0) ? 'Oui' : 'Non'
            ]);
        }

        return $row;
    }

    /**
     * Styles du fichier Excel
     * 
     * @param Worksheet $sheet
     * @return array
     */
    public function styles(Worksheet $sheet)
    {
        return [
            // Style de l'en-tête
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['argb' => Color::COLOR_WHITE],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['argb' => '4e73df'],
                ],
            ],
            
            // Bordures pour toutes les cellules
            'A1:' . $sheet->getHighestColumn() . $sheet->getHighestRow() => [
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['argb' => 'dee2e6'],
                    ],
                ],
            ],
        ];
    }

    /**
     * Largeurs des colonnes
     * 
     * @return array
     */
    public function columnWidths(): array
    {
        $widths = [
            'A' => 8,   // ID
            'B' => 25,  // Nom
            'C' => 20,  // Slug
            'D' => 40,  // Description
            'E' => 12,  // Couleur
            'F' => 10,  // Statut
            'G' => 12,  // Ordre
            'H' => 18,  // Créé le
            'I' => 18,  // Modifié le
        ];

        // Largeurs supplémentaires pour les stats
        if ($this->includeStats) {
            $widths['J'] = 15; // Prix feuilles
            $widths['K'] = 18; // Forfaits découpe
            $widths['L'] = 18; // Utilisé en devis
            $widths['M'] = 20; // Tarification complète
        }

        return $widths;
    }

    /**
     * Titre de la feuille
     * 
     * @return string
     */
    public function title(): string
    {
        return 'Matériaux';
    }

    /**
     * Applique les filtres à la requête
     * 
     * @param \Illuminate\Database\Eloquent\Builder $query
     */
    private function applyFilters($query): void
    {
        // Filtre par recherche
        if (!empty($this->filters['search'])) {
            $query->search($this->filters['search']);
        }

        // Filtre par statut actif
        if (isset($this->filters['active'])) {
            if ($this->filters['active'] === 'true') {
                $query->active();
            } elseif ($this->filters['active'] === 'false') {
                $query->where('active', false);
            }
        }

        // Filtre par tarification
        if (!empty($this->filters['has_pricing'])) {
            if ($this->filters['has_pricing'] === 'complete') {
                $query->whereHas('sheetPrices')
                      ->whereHas('cuttingFees');
            } elseif ($this->filters['has_pricing'] === 'incomplete') {
                $query->where(function($q) {
                    $q->whereDoesntHave('sheetPrices')
                      ->orWhereDoesntHave('cuttingFees');
                });
            }
        }

        // Filtre par IDs spécifiques (pour export sélection)
        if (!empty($this->filters['ids'])) {
            $query->whereIn('id', $this->filters['ids']);
        }

        // Filtre par dates
        if (!empty($this->filters['date_from'])) {
            $query->where('created_at', '>=', $this->filters['date_from']);
        }
        
        if (!empty($this->filters['date_to'])) {
            $query->where('created_at', '<=', $this->filters['date_to']);
        }
    }
}