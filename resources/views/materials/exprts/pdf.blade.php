{{-- 
    Template PDF pour l'export des matériaux
    
    Fichier : resources/views/materials/exports/pdf.blade.php
    
    Variables disponibles :
    - $materials : Collection des matériaux
    - $includeStats : Boolean pour inclure les statistiques
    - $filters : Array des filtres appliqués
    - $exported_at : Date/heure d'export
    - $exported_by : Nom de l'utilisateur
    - $total_count : Nombre total de matériaux
--}}

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Export Matériaux - {{ $exported_at }}</title>
    <style>
        /* Styles pour PDF - Inline CSS requis */
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            line-height: 1.4;
            margin: 0;
            padding: 15px;
            color: #333;
        }
        
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #4e73df;
            padding-bottom: 10px;
        }
        
        .header h1 {
            margin: 0 0 5px 0;
            color: #4e73df;
            font-size: 18px;
        }
        
        .header .subtitle {
            margin: 0;
            color: #666;
            font-size: 11px;
        }
        
        .export-info {
            background-color: #f8f9fc;
            padding: 8px;
            margin-bottom: 15px;
            border-left: 3px solid #4e73df;
            font-size: 9px;
        }
        
        .export-info table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .export-info td {
            padding: 2px 5px;
            vertical-align: top;
        }
        
        .filters {
            margin-bottom: 15px;
            background-color: #e3f2fd;
            padding: 8px;
            border-radius: 3px;
        }
        
        .filters h3 {
            margin: 0 0 5px 0;
            font-size: 11px;
            color: #1976d2;
        }
        
        .filter-item {
            display: inline-block;
            background-color: white;
            padding: 2px 6px;
            margin: 2px;
            border-radius: 2px;
            font-size: 8px;
            border: 1px solid #ddd;
        }
        
        .materials-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        
        .materials-table th {
            background-color: #4e73df;
            color: white;
            padding: 6px 4px;
            text-align: left;
            font-weight: bold;
            font-size: 9px;
            border: 1px solid #dee2e6;
        }
        
        .materials-table td {
            padding: 4px;
            border: 1px solid #dee2e6;
            font-size: 8px;
            vertical-align: top;
        }
        
        .materials-table tbody tr:nth-child(even) {
            background-color: #f8f9fc;
        }
        
        .materials-table tbody tr:hover {
            background-color: #e3f2fd;
        }
        
        .color-badge {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            border: 1px solid #ddd;
        }
        
        .status-active {
            color: #1cc88a;
            font-weight: bold;
        }
        
        .status-inactive {
            color: #858796;
        }
        
        .text-center {
            text-align: center;
        }
        
        .text-right {
            text-align: right;
        }
        
        .footer {
            position: fixed;
            bottom: 15px;
            left: 15px;
            right: 15px;
            text-align: center;
            font-size: 8px;
            color: #666;
            border-top: 1px solid #dee2e6;
            padding-top: 5px;
        }
        
        .page-break {
            page-break-before: always;
        }
        
        .summary-stats {
            display: flex;
            justify-content: space-around;
            margin-bottom: 15px;
            background-color: #f8f9fc;
            padding: 10px;
            border-radius: 3px;
        }
        
        .stat-item {
            text-align: center;
            flex: 1;
        }
        
        .stat-number {
            font-size: 14px;
            font-weight: bold;
            color: #4e73df;
            display: block;
        }
        
        .stat-label {
            font-size: 8px;
            color: #666;
            text-transform: uppercase;
        }
    </style>
</head>
<body>
    {{-- En-tête du document --}}
    <div class="header">
        <h1>Export des Matériaux</h1>
        <p class="subtitle">DYM Manufacture - Système de gestion des devis</p>
    </div>

    {{-- Informations d'export --}}
    <div class="export-info">
        <table>
            <tr>
                <td><strong>Exporté le :</strong></td>
                <td>{{ $exported_at }}</td>
                <td><strong>Exporté par :</strong></td>
                <td>{{ $exported_by }}</td>
            </tr>
            <tr>
                <td><strong>Total matériaux :</strong></td>
                <td>{{ $total_count }}</td>
                <td><strong>Format :</strong></td>
                <td>PDF</td>
            </tr>
        </table>
    </div>

    {{-- Filtres appliqués --}}
    @if(!empty(array_filter($filters)))
        <div class="filters">
            <h3>Filtres appliqués :</h3>
            @if(!empty($filters['search']))
                <span class="filter-item">Recherche: "{{ $filters['search'] }}"</span>
            @endif
            @if(!empty($filters['active']))
                <span class="filter-item">Statut: {{ $filters['active'] === 'true' ? 'Actifs' : 'Inactifs' }}</span>
            @endif
            @if(!empty($filters['has_pricing']))
                <span class="filter-item">Tarification: {{ $filters['has_pricing'] === 'complete' ? 'Complète' : 'Incomplète' }}</span>
            @endif
            @if(!empty($filters['date_from']) || !empty($filters['date_to']))
                <span class="filter-item">
                    Période: {{ $filters['date_from'] ?? 'Début' }} → {{ $filters['date_to'] ?? 'Fin' }}
                </span>
            @endif
        </div>
    @endif

    {{-- Statistiques rapides --}}
    @if($includeStats)
        <div class="summary-stats">
            <div class="stat-item">
                <span class="stat-number">{{ $materials->where('active', true)->count() }}</span>
                <span class="stat-label">Actifs</span>
            </div>
            <div class="stat-item">
                <span class="stat-number">{{ $materials->where('active', false)->count() }}</span>
                <span class="stat-label">Inactifs</span>
            </div>
            <div class="stat-item">
                <span class="stat-number">{{ $materials->filter(fn($m) => $m->sheet_prices_count > 0 && $m->cutting_fees_count > 0)->count() }}</span>
                <span class="stat-label">Avec tarification</span>
            </div>
            <div class="stat-item">
                <span class="stat-number">{{ $materials->where('quote_lines_count', '>', 0)->count() }}</span>
                <span class="stat-label">Utilisés</span>
            </div>
        </div>
    @endif

    {{-- Tableau des matériaux --}}
    <table class="materials-table">
        <thead>
            <tr>
                <th style="width: 30px;">ID</th>
                <th style="width: 20px;">Couleur</th>
                <th style="width: 80px;">Nom</th>
                <th style="width: 60px;">Slug</th>
                <th style="width: 100px;">Description</th>
                <th style="width: 30px;">Statut</th>
                <th style="width: 25px;">Ordre</th>
                @if($includeStats)
                    <th style="width: 25px;">Prix</th>
                    <th style="width: 25px;">Forfaits</th>
                    <th style="width: 25px;">Devis</th>
                @endif
                <th style="width: 40px;">Créé le</th>
            </tr>
        </thead>
        <tbody>
            @foreach($materials as $material)
                <tr>
                    <td class="text-center">{{ $material->id }}</td>
                    <td class="text-center">
                        <span class="color-badge" style="background-color: {{ $material->color_code }};"></span>
                    </td>
                    <td><strong>{{ $material->name }}</strong></td>
                    <td>{{ $material->slug }}</td>
                    <td>{{ Str::limit($material->description, 50) }}</td>
                    <td class="text-center">
                        <span class="{{ $material->active ? 'status-active' : 'status-inactive' }}">
                            {{ $material->active ? 'Actif' : 'Inactif' }}
                        </span>
                    </td>
                    <td class="text-center">{{ $material->sort_order }}</td>
                    @if($includeStats)
                        <td class="text-center">{{ $material->sheet_prices_count ?? 0 }}</td>
                        <td class="text-center">{{ $material->cutting_fees_count ?? 0 }}</td>
                        <td class="text-center">{{ $material->quote_lines_count ?? 0 }}</td>
                    @endif
                    <td class="text-center">{{ $material->created_at?->format('d/m/Y') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Pied de page --}}
    <div class="footer">
        <p>
            Document généré automatiquement par DYM Manufacture - {{ $exported_at }}
            | Page <span class="pagenum"></span>
        </p>
    </div>

    {{-- Page de détails si statistiques incluses --}}
    @if($includeStats && $materials->count() > 0)
        <div class="page-break">
            <div class="header">
                <h1>Détails des Statistiques</h1>
                <p class="subtitle">Analyse détaillée des matériaux</p>
            </div>

            {{-- Tableau récapitulatif --}}
            <table class="materials-table">
                <thead>
                    <tr>
                        <th>Matériau</th>
                        <th class="text-center">Prix feuilles</th>
                        <th class="text-center">Forfaits découpe</th>
                        <th class="text-center">Lignes de devis</th>
                        <th class="text-center">Tarification complète</th>
                        <th class="text-center">Dernière utilisation</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($materials->sortByDesc('quote_lines_count') as $material)
                        <tr>
                            <td>
                                <span class="color-badge" style="background-color: {{ $material->color_code }};"></span>
                                <strong>{{ $material->name }}</strong>
                            </td>
                            <td class="text-center">{{ $material->sheet_prices_count ?? 0 }}</td>
                            <td class="text-center">{{ $material->cutting_fees_count ?? 0 }}</td>
                            <td class="text-center">{{ $material->quote_lines_count ?? 0 }}</td>
                            <td class="text-center">
                                {{ ($material->sheet_prices_count > 0 && $material->cutting_fees_count > 0) ? 'Oui' : 'Non' }}
                            </td>
                            <td class="text-center">
                                {{-- Ici on pourrait ajouter la date de dernière utilisation --}}
                                -
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            {{-- Résumé --}}
            <div style="margin-top: 20px; padding: 10px; background-color: #f8f9fc; border-radius: 3px;">
                <h3 style="margin: 0 0 10px 0; color: #4e73df;">Résumé de l'analyse</h3>
                <ul style="margin: 0; padding-left: 15px; font-size: 9px;">
                    <li>{{ $materials->where('active', true)->count() }} matériaux actifs sur {{ $materials->count() }} au total</li>
                    <li>{{ $materials->filter(fn($m) => $m->sheet_prices_count > 0 && $m->cutting_fees_count > 0)->count() }} matériaux avec tarification complète</li>
                    <li>{{ $materials->where('quote_lines_count', '>', 0)->count() }} matériaux utilisés dans des devis</li>
                    <li>{{ $materials->where('quote_lines_count', 0)->count() }} matériaux jamais utilisés</li>
                </ul>
            </div>
        </div>
    @endif
</body>
</html>