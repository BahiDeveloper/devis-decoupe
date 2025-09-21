<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Export Devis DYM</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; }
        .header { text-align: center; margin-bottom: 30px; }
        .stats { margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f8f9fa; font-weight: bold; }
        .text-right { text-align: right; }
        .status { padding: 2px 6px; border-radius: 3px; font-size: 11px; }
        .status-definitif { background-color: #d4edda; color: #155724; }
        .status-provisoire { background-color: #fff3cd; color: #856404; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Export des Devis - DYM Manufacture</h1>
        <p>Généré le {{ $export_date }}</p>
    </div>
    
    <div class="stats">
        <strong>{{ $total_count }}</strong> devis exportés | 
        <strong>{{ number_format($total_value, 0, ',', ' ') }} FCFA</strong> de valeur totale
    </div>
    
    <table>
        <thead>
            <tr>
                <th>N° Devis</th>
                <th>Client</th>
                <th>Statut</th>
                <th>Mode</th>
                <th class="text-right">Total TTC</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            @foreach($quotes as $quote)
            <tr>
                <td>{{ $quote->quote_number }}</td>
                <td>{{ $quote->client->name ?? 'N/A' }}</td>
                <td>
                    <span class="status status-{{ $quote->status }}">
                        {{ $quote->status_label }}
                    </span>
                </td>
                <td>{{ $quote->client_provides_sheets ? 'Client' : 'DYM' }}</td>
                <td class="text-right">{{ $quote->formatted_total }}</td>
                <td>{{ $quote->created_at->format('d/m/Y') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>