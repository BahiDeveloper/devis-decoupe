{{-- view/cotes/pdf.blade.php --}}
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Devis {{ $quote->quote_number }}</title>
    <style>
        @page {
            margin: 2cm 2.5cm;
            size: A4;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, 'Helvetica Neue', sans-serif;
        }
        
        body {
            padding-right: 15px;
            font-size: 10px;
            line-height: 1.3;
            color: #2c3e50;
            background: #fff;
            padding: 0;
            margin: 0;
        }
        
        /* Conteneur principal avec marges internes */
        .page-container {
            width: 95%;
            max-width: 95%;
            padding: 15px 10px;
            margin: 0 auto;
            background: #fff;
        }
        
        /* En-tête compact */
        .header {
            width: 100%;
            margin-bottom: 16px;
            padding-bottom: 10px;
            border-bottom: 2px solid #2980b9;
        }
        
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .company-cell {
            width: 58%;
            vertical-align: top;
            padding-right: 15px;
        }
        
        .quote-cell {
            width: 42%;
            vertical-align: top;
            background-color: #f8f9fa;
            padding: 12px;
            border: 1px solid #dee2e6;
        }
        
        .company-name {
            font-size: 20px;
            font-weight: bold;
            color: #2980b9;
            margin-bottom: 3px;
            letter-spacing: -0.3px;
        }
        
        .company-tagline {
            font-size: 11px;
            color: #3498db;
            font-style: italic;
            margin-bottom: 8px;
            font-weight: 600;
        }
        
        .company-details {
            font-size: 10px;
            color: #666;
            line-height: 1.4;
        }
        
        .quote-title {
            font-size: 22px;
            font-weight: bold;
            color: #2980b9;
            margin-bottom: 6px;
            text-align: center;
            letter-spacing: 1px;
        }
        
        .quote-number {
            font-size: 13px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 8px;
            text-align: center;
        }
        
        .quote-meta {
            font-size: 10px;
            color: #666;
            line-height: 1.5;
            text-align: center;
        }
        
        .status-badge {
            background-color: #f39c12;
            color: white;
            padding: 6px;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        /* Sections avec titres compacts */
        .section {
            margin-bottom: 15px;
        }
        
        .section-title {
            font-size: 11px;
            font-weight: bold;
            color: #2980b9;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            padding: 6px 0 4px 0;
            border-bottom: 1.5px solid #3498db;
        }
        
        /* Section client compacte */
        .client-section {
            background-color: #f8f9fa;
            padding: 12px;
            border-left: 3px solid #3498db;
            border: 1px solid #e9ecef;
        }
        
        .client-name {
            font-size: 15px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 6px;
        }
        
        .client-details {
            font-size: 12px;
            color: #555;
            line-height: 1.5;
        }
        
        .label {
            font-weight: 600;
            color: #2980b9;
        }
        
        /* Note laser compacte */
        .laser-note {
            background-color: #fff3cd;
            border: 1px solid #ffc107;
            padding: 10px;
            margin: 12px 0;
            border-left: 4px solid #f39c12;
        }
        
        .laser-note-title {
            font-weight: bold;
            font-size: 11px;
            color: #856404;
            margin-bottom: 5px;
        }
        
        .laser-note-text {
            font-size: 12px;
            color: #856404;
            line-height: 1.4;
        }
        
        /* Tableau principal compact */
        .quote-table {
            width: 98%;
            border-collapse: collapse;
            border: 1px solid #dee2e6;
            margin-bottom: 15px;
            table-layout: fixed;
        }
        
        .quote-table th {
            background-color: #2980b9;
            color: white;
            padding: 8px 6px;
            text-align: left;
            font-weight: bold;
            font-size: 12px;
            text-transform: uppercase;
            border: 1px solid #fff;
        }
        
        .quote-table td {
            padding: 8px 6px;
            border: 1px solid #dee2e6;
            vertical-align: top;
            font-size: 12px;
        }
        
        .quote-table tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        
        /* Colonnes optimisées */
        .col-description { width: 22%; }
        .col-qty { width: 6%; text-align: center; }
        .col-laser { width: 10%; text-align: center; }
        .col-price { width: 12%; text-align: right; }
        .col-subtotal { width: 13%; text-align: right; }
        
        .material-name {
            font-weight: bold;
            color: #2980b9;
            font-size: 10px;
            margin-bottom: 3px;
        }
        
        .material-details {
            font-size: 10px;
            color: #666;
            line-height: 1.3;
        }
        
        .thickness-value {
            font-weight: bold;
            color: #2980b9;
            background-color: #e3f2fd;
            padding: 1px 3px;
            font-size: 12px;
        }

        .material-element{
            font-size: 12px;
            font-weight: bold;
        }

        .size-value {
            font-weight: bold;
            color: #2980b9;
            background-color: #e3f2fd;
            padding: 1px 3px;
            font-size: 12px;
        }
        
        /* Temps laser */
        .laser-time {
            font-weight: bold;
            color: #27ae60;
            font-size: 10px;
        }
        
        .laser-pending {
            color: #dc3545;
            font-weight: bold;
            font-size: 10px;
            text-transform: lowercase;
        }
        
        /* Totaux compacts */
        .totals-container {
            margin-top: 15px;
        }
        
        .totals-table-wrapper {
            width: 98%;
            max-width: 98%;
            border-collapse: collapse;
        }
        
        .totals-spacer {
            width: 45%;
        }
        
        .totals-cell {
            width: 55%;
            vertical-align: top;
        }
        
        .totals-section {
            background-color: #f8f9fa;
            padding: 12px;
            border: 1px solid #dee2e6;
            border-left: 3px solid #2980b9;
        }
        
        .totals-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .totals-table td {
            padding: 5px 8px;
            border-bottom: 1px solid #dee2e6;
            font-size: 13px;
        }

        td {
            overflow-wrap: break-word;
        }
        
        .totals-table tr:last-child td {
            border-bottom: none;
        }
        
        .total-label {
            font-weight: 600;
            text-align: left;
            color: #2c3e50;
        }
        
        .total-value {
            font-weight: bold;
            text-align: right;
            color: #2980b9;
        }
        
        .total-ht {
            background-color: #e9ecef;
            font-size: 11px;
        }
        
        .total-ttc {
            background-color: #2980b9;
            color: white;
            font-size: 12px;
            font-weight: bold;
        }
        
        .total-ttc td {
            color: white;
            padding: 8px;
        }
        
        /* Sections fichiers et notes compactes */
        .files-section, .notes-section {
            background-color: #f0f7ff;
            padding: 10px;
            border: 1px solid #b3d9ff;
            border-left: 3px solid #3498db;
            margin-bottom: 12px;
        }
        
        .file-item {
            margin-bottom: 5px;
            font-size: 9px;
            padding: 3px 0;
            border-bottom: 1px dotted #ccc;
        }
        
        .file-item:last-child {
            border-bottom: none;
        }
        
        /* Footer compact */
        .footer {
            margin-top: 18px;
            padding: 12px;
            border-top: 1px solid #dee2e6;
            text-align: center;
            background-color: #f8f9fa;
        }
        
        .footer-company {
            font-weight: bold;
            color: #2980b9;
            font-size: 10px;
            margin-bottom: 5px;
        }
        
        .footer-content {
            font-size: 8px;
            color: #666;
            line-height: 1.5;
        }
        
        /* Utilitaires */
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        .no-break { page-break-inside: avoid; }
    </style>
</head>
<body>
<div class="page-container">
    <!-- En-tête -->
    <div class="header no-break">
        <table class="header-table">
            <tr>
                <td class="company-cell">
                    <div class="company-name">{{ $company->name ?: 'DYM DEVIS-DECOUPE' }}</div>
                    <div class="company-tagline">{{ $company->slogan ?: 'Spécialiste de la découpe laser de précision' }}</div>
                    <div class="company-details">
                        <span class="label">Adresse:</span> 
                        @if($company->address || $company->city || $company->country)
                            {{ trim(collect([$company->address, $company->city, $company->country])->filter()->implode(', ')) }}
                        @else
                            Abidjan, Côte d'Ivoire
                        @endif
                        <br>
                        
                        @if($company->phone || $company->phone_1)
                            <span class="label">Téléphone:</span> {{ $company->phone ?: $company->phone_1 }}<br>
                        @else
                            <span class="label">Téléphone:</span> +225 XX XX XX XX<br>
                        @endif
                        
                        <span class="label">Email:</span> {{ $company->email ?: 'contact@dym-solutions.com' }}
                        
                        @if($company->website)
                            <br><span class="label">Site web:</span> {{ $company->website }}
                        @endif
                    </div>
                </td>
                <td class="quote-cell">
                    <div class="quote-title">DEVIS</div>
                    <div class="quote-number">N° {{ ($company->quote_number_prefix ?: 'DV') }}-{{ $quote->quote_number }}</div>
                    <div class="quote-meta">
                        <span class="label">Date:</span> {{ $quote->created_at->format('d/m/Y') }}<br>
                        <span class="label">Validité:</span> {{ $company->quote_validity_days ?: 30 }} jours<br>
                        <span class="label">Statut:</span> <span class="status-badge">{{ strtoupper(str_replace('_', ' ', $quote->status)) }}</span>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Section client -->
    <div class="section no-break">
        <div class="section-title">INFORMATIONS CLIENT</div>
        <div class="client-section">
            <div class="client-name">{{ $quote->client->company_name ?: $quote->client->name }}</div>
            <div class="client-details">
                @if($quote->client->contact_name && $quote->client->company_name)
                    <span class="label">Contact:</span> {{ $quote->client->contact_name }}<br>
                @endif
                @if($quote->client->address)
                    <span class="label">Adresse:</span> {{ $quote->client->address }}<br>
                @endif
                <span class="label">Type:</span> {{ $quote->client->company_name ? 'Entreprise' : 'Particulier' }}<br>
                @if($quote->client->phone)
                    <span class="label">Téléphone:</span> {{ $quote->client->phone }}<br>
                @endif
                @if($quote->client->email)
                    <span class="label">Email:</span> {{ $quote->client->email }}
                @endif
            </div>
        </div>
    </div>

    <!-- Note laser -->
    <div class="laser-note no-break">
        <div class="laser-note-title">ATTENTION - Temps laser et impact sur le devis</div>
        <div class="laser-note-text">
            {{ $company->notes_laser ?: 'Le temps laser affiché est estimatif et peut impacter le montant final selon la complexité des découpes. Les temps "en attente" seront confirmés après analyse des fichiers DXF. Un supplément pourra être appliqué.' }}
        </div>
    </div>

    <!-- Tableau détaillé -->
    <div class="section no-break">
        <div class="section-title">DETAIL DU DEVIS</div>
        
        <table class="quote-table">
            <thead>
                <tr>
                    <th class="col-description">Matériaux</th>
                    <th class="col-qty">Qté</th>
                    <th class="col-laser">Temps Laser</th>
                    @if(!$quote->client_provides_sheets)
                        <th class="col-price">PU Tôle</th>
                        <th class="col-subtotal">Total Tôle</th>
                    @endif
                    <th class="col-price">PU Découpe</th>
                    <th class="col-subtotal">Total Découpe</th>
                </tr>
            </thead>
            <tbody>
                @foreach($quote->lines as $line)
                <tr>
                    <td> 
                        <div class="material-name">{{ $line->material->name }}</div>
                        <div class="material-details">
                            <span class="material-element">Épaisseur</span>: <span class="thickness-value">{{ $line->thickness_mm }}mm</span>
                            @if($line->laser_subtotal > 0) 
                                <br><span class="label">Confirmé:</span> {{ number_format($line->laser_time_seconds/60, 2) }} min
                            @endif
                            <br>
                            <span class="material-element">Taille</span>: <span class="size-value">1m/2m</span>
                        </div>
                    </td>
                    <td class="text-center font-bold">{{ $line->quantity }}</td>
                    <td class="text-center">
                        @if(isset($line->laser_time_per_sheet) && $line->laser_time_per_sheet > 0)
                            <span class="laser-time">
                                {{ $line->laser_time_per_sheet }} sec
                            </span>
                            <br>
                            <span>Prix: {{ number_format($line->laser_time_per_sheet * ($company->laser_cost_per_second ?: 5), 0) }} F</span>
                        @else
                            <span class="laser-pending">en attente</span>
                        @endif
                    </td>
                    @if(!$quote->client_provides_sheets)
                        <td class="text-right">{{ number_format($line->sheet_unit_price, 0, ',', ' ') }} F</td>
                        <td class="text-right font-bold">{{ number_format($line->sheet_unit_price * $line->quantity, 0, ',', ' ') }} F</td>
                    @endif
                    <td class="text-right">{{ number_format($line->cutting_fee / $line->quantity, 0, ',', ' ') }} F</td>
                    <td class="text-right font-bold">{{ number_format($line->cutting_fee, 0, ',', ' ') }} F</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Totaux -->
    <div class="totals-container no-break">
        <table class="totals-table-wrapper">
            <tr>
                <td class="totals-spacer"></td>
                <td class="totals-cell">
                    <div class="totals-section">
                        <table class="totals-table">
                            @if(!$quote->client_provides_sheets && $quote->subtotal_sheets > 0)
                            <tr>
                                <td class="total-label">Total feuilles:</td>
                                <td class="total-value">{{ number_format($quote->subtotal_sheets, 0, ',', ' ') }} F</td>
                            </tr>
                            @endif
                            
                            <tr>
                                <td class="total-label">Total découpe:</td>
                                <td class="total-value">{{ number_format($quote->subtotal_cutting, 0, ',', ' ') }} F</td>
                            </tr>
                            
                            @if($quote->subtotal_laser > 0)
                            <tr>
                                <td class="total-label">Total laser:</td>
                                <td class="total-value">{{ number_format($quote->subtotal_laser, 0, ',', ' ') }} F</td>
                            </tr>
                            @endif
                            
                            @if($quote->preparation_fee_amount > 0)
                            <tr>
                                <td class="total-label">Frais de préparation:</td>
                                <td class="total-value">{{ number_format($quote->preparation_fee_amount, 0, ',', ' ') }} F</td>
                            </tr>
                            @endif
                            
                            <tr class="total-ht">
                                <td class="total-label">Sous-total HT:</td>
                                <td class="total-value">{{ number_format($quote->total_ht, 0, ',', ' ') }} F</td>
                            </tr>
                            
                            <tr>
                                <td class="total-label">TVA ({{ $company->tva_rate ?: $quote->tva_rate }}%):</td>
                                <td class="total-value">{{ number_format($quote->tva_amount, 0, ',', ' ') }} F</td>
                            </tr>
                            
                            <tr class="total-ttc">
                                <td class="total-label">TOTAL TTC:</td>
                                <td class="total-value">{{ number_format($quote->total_ttc, 0, ',', ' ') }} F</td>
                            </tr>
                        </table>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Fichiers DXF -->
    @if($quote->dxfFiles->count() > 0)
    <div class="section no-break">
        <div class="section-title">FICHIERS DXF FOURNIS</div>
        <div class="files-section">
            @foreach($quote->dxfFiles as $file)
            <div class="file-item">
                <span class="label">Fichier:</span> {{ $file->original_name }} 
                <span class="label">Uploadé:</span> {{ $file->uploaded_at->format('d/m/Y') }}
                @if($file->laser_time_seconds)
                    - <span class="label">Temps:</span> {{ number_format($file->laser_time_seconds/60, 2) }} min
                @endif
            </div>
            @endforeach
        </div>
    </div>
    @endif

    <!-- Notes -->
    @if($quote->client_notes)
    <div class="section no-break">
        <div class="section-title">NOTES DU CLIENT</div>
        <div class="notes-section">
            <p>{{ $quote->client_notes }}</p>
        </div>
    </div>
    @endif

    <!-- Footer -->
    <div class="footer">
        <div class="footer-company">{{ $company->name ?: 'DYM DEVIS-DECOUPE' }}</div>
        <div class="footer-content">
            @if($company->address || $company->city || $company->country)
                {{ trim(collect([$company->address, $company->city, $company->country])->filter()->implode(', ')) }}
            @else
                Abidjan, Côte d'Ivoire
            @endif
            
            @if($company->phone || $company->phone_1)
                | {{ $company->phone ?: $company->phone_1 }}
            @else
                | +225 XX XX XX XX
            @endif
            
            | {{ $company->email ?: 'contact@dym-solutions.com' }}
            
            @if($company->website)
                | {{ $company->website }}
            @endif
            <br>
            
            Devis généré le {{ now()->format('d/m/Y à H:i') }} - Document confidentiel
            
            @if($company->siret)
                - SIRET: {{ $company->siret }}
            @endif
            <br>
            
            <em>{{ $company->mot_remerciement ?: 'Merci pour votre confiance ! Notre équipe reste à votre disposition.' }}</em>
        </div>
    </div>
</div>
</body>
</html>