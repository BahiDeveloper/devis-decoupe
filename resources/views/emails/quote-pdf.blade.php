<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Devis {{ $quote->quote_number }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            text-align: center;
            background: linear-gradient(135deg, #3B82F6, #8B5CF6);
            color: white;
            padding: 30px 20px;
            border-radius: 10px 10px 0 0;
            margin-bottom: 0;
        }
        
        .header h1 {
            margin: 0;
            font-size: 28px;
        }
        
        .header p {
            margin: 10px 0 0 0;
            opacity: 0.9;
        }
        
        .content {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 0 0 10px 10px;
            border: 1px solid #e9ecef;
        }
        
        .quote-info {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            border-left: 4px solid #3B82F6;
        }
        
        .quote-info h3 {
            margin: 0 0 15px 0;
            color: #1e40af;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            padding: 5px 0;
            border-bottom: 1px solid #f1f3f4;
        }
        
        .info-row:last-child {
            border-bottom: none;
        }
        
        .label {
            font-weight: 600;
            color: #666;
        }
        
        .value {
            color: #333;
            font-weight: 500;
        }
        
        .total {
            font-size: 18px;
            color: #059669;
            font-weight: bold;
        }
        
        .cta-section {
            text-align: center;
            margin: 30px 0;
        }
        
        .btn-primary {
            display: inline-block;
            background: #3B82F6;
            color: white;
            padding: 12px 30px;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            margin: 10px;
        }
        
        .btn-success {
            background: #059669;
        }
        
        .btn-secondary {
            background: #6B7280;
        }
        
        .footer {
            text-align: center;
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #e9ecef;
            color: #666;
            font-size: 14px;
        }
        
        .contact-info {
            background: #e8f4f8;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .status-definitif { background: #E9D5FF; color: #7C3AED; }
        .status-envoye { background: #C7D2FE; color: #4338CA; }
        .status-accepte { background: #D1FAE5; color: #059669; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $companyName }}</h1>
        <p>Votre devis de découpe laser</p>
    </div>
    
    <div class="content">
        <h2>Bonjour {{ $clientName }},</h2>
        
        <p>Nous avons le plaisir de vous transmettre votre devis de découpe laser en pièce jointe.</p>
        
        <div class="quote-info">
            <h3>📋 Récapitulatif du devis</h3>
            
            <div class="info-row">
                <span class="label">Numéro de devis:</span>
                <span class="value"><strong>{{ $quote->quote_number }}</strong></span>
            </div>
            
            <div class="info-row">
                <span class="label">Date de création:</span>
                <span class="value">{{ $quote->created_at->format('d/m/Y') }}</span>
            </div>
            
            @if($quote->valid_until)
            <div class="info-row">
                <span class="label">Valide jusqu'au:</span>
                <span class="value">{{ $quote->valid_until->format('d/m/Y') }}</span>
            </div>
            @endif
            
            <div class="info-row">
                <span class="label">Statut:</span>
                <span class="value">
                    <span class="status-badge status-{{ str_replace(' ', '_', strtolower($quote->status)) }}">
                        {{ ucfirst(str_replace('_', ' ', $quote->status)) }}
                    </span>
                </span>
            </div>
            
            <div class="info-row">
                <span class="label">Mode de fourniture:</span>
                <span class="value">{{ $quote->client_provides_sheets ? 'Vous fournissez les feuilles' : 'Nous fournissons les feuilles' }}</span>
            </div>
            
            <div class="info-row">
                <span class="label">Nombre de lignes:</span>
                <span class="value">{{ $quote->lines->count() }} article(s)</span>
            </div>
            
            <div class="info-row" style="border-top: 2px solid #059669; padding-top: 15px; margin-top: 15px;">
                <span class="label total">TOTAL TTC:</span>
                <span class="value total">{{ number_format($quote->total_ttc, 0, ',', ' ') }} FCFA</span>
            </div>
        </div>
        
        @if($quote->client_notes)
        <div style="background: #FEF3C7; padding: 15px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #F59E0B;">
            <h4 style="margin: 0 0 10px 0; color: #92400E;">📝 Notes importantes</h4>
            <p style="margin: 0; color: #78350F;">{{ $quote->client_notes }}</p>
        </div>
        @endif
        
        <div class="cta-section">
            <h3>Prochaines étapes</h3>
            <p>Pour accepter ce devis et lancer la production :</p>
            
            <a href="mailto:{{ config('app.company_email', 'contact@dym-solutions.com') }}?subject=Acceptation devis {{ $quote->quote_number }}&body=Bonjour,%0D%0A%0D%0AJe confirme accepter le devis {{ $quote->quote_number }} d'un montant de {{ number_format($quote->total_ttc, 0, ',', ' ') }} FCFA.%0D%0A%0D%0ACordialement," 
               class="btn-primary btn-success">
                ✅ Accepter le devis
            </a>
            
            <a href="mailto:{{ config('app.company_email', 'contact@dym-solutions.com') }}?subject=Question sur devis {{ $quote->quote_number }}" 
               class="btn-primary">
                💬 Poser une question
            </a>
        </div>
        
        <div class="contact-info">
            <h4 style="margin: 0 0 15px 0; color: #1e40af;">📞 Restons en contact</h4>
            <p style="margin: 5px 0;">
                <strong>Email:</strong> {{ config('app.company_email', 'contact@dym-solutions.com') }}<br>
                <strong>Téléphone:</strong> {{ config('app.company_phone', '+225 XX XX XX XX') }}<br>
                <strong>Adresse:</strong> {{ config('app.company_address', 'Abidjan, Côte d\'Ivoire') }}
            </p>
        </div>
        
        <p style="margin-top: 30px;">
            Nous restons à votre disposition pour toute question ou clarification concernant ce devis.
        </p>
        
        <p>
            Cordialement,<br>
            <strong>L'équipe {{ $companyName }}</strong>
        </p>
    </div>
    
    <div class="footer">
        <p>
            Cet email a été généré automatiquement le {{ now()->format('d/m/Y à H:i') }}<br>
            {{ $companyName }} - Spécialiste de la découpe laser de précision
        </p>
    </div>
</body>
</html>