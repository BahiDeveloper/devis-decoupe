<?php

namespace App\Http\Controllers;

use App\Models\CompanyInfo;
use App\Models\Quote;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class QuotePdfController extends Controller
{
    /**
     * Générer et télécharger le PDF du devis
     */
    public function generatePdf(Quote $quote)
    {
        // Vérifier les autorisations
        // $this->authorize('view', $quote);
        
        // Charger les relations nécessaires
        $quote->load(['client', 'lines.material', 'dxfFiles', 'user']);
        
        // Données pour le PDF
        $data = [
            'quote' => $quote,
            'company' => [
                'name' => config('app.company_name', 'DYM Solutions'),
                'address' => config('app.company_address', 'Abidjan, Côte d\'Ivoire'),
                'phone' => config('app.company_phone', '+225 XX XX XX XX'),
                'email' => config('app.company_email', 'contact@dym-solutions.com'),
                'logo' => public_path('images/logo.png')
            ]
        ];
        
        // Configuration PDF
        $pdf = Pdf::loadView('quotes.pdf', $data);
        $pdf->setPaper('A4', 'portrait');
        $pdf->setOptions([
            'dpi' => 150,
            'defaultFont' => 'sans-serif',
            'isRemoteEnabled' => true,
            'isHtml5ParserEnabled' => true
        ]);
        
        // Nom du fichier
        $filename = "Devis_{$quote->quote_number}_{$quote->client->company_name}_{now()->format('Y-m-d')}.pdf";
        $filename = $this->sanitizeFilename($filename);
        
        // Enregistrer dans l'historique
        $quote->histories()->create([
            'action' => 'pdf_generated',
            'description' => 'PDF du devis généré',
            'user_id' => auth()->id()
        ]);
        
        // Retourner le PDF pour téléchargement
        return $pdf->download($filename);
    }
    
    /**
     * Prévisualiser le PDF dans le navigateur
     */
    // public function previewPdf(Quote $quote)
    // {
    //     // $this->authorize('view', $quote);
        
    //     $quote->load(['client', 'lines.material', 'dxfFiles', 'user']);
        
    //     $data = [
    //         'quote' => $quote,
    //         'company' => [
    //             'name' => config('app.company_name', 'DYM Solutions'),
    //             'address' => config('app.company_address', 'Abidjan, Côte d\'Ivoire'),
    //             'phone' => config('app.company_phone', '+225 XX XX XX XX'),
    //             'email' => config('app.company_email', 'contact@dym-solutions.com'),
    //             'logo' => public_path('images/logo.png')
    //         ]
    //     ];
        
    //     $pdf = Pdf::loadView('quotes.pdf', $data);
    //     $pdf->setPaper('A4', 'portrait');
        
    //     return $pdf->stream("Devis_{$quote->quote_number}.pdf");
    // }

    // public function previewPdf(Quote $quote)
    // {
    //     // $this->authorize('view', $quote);
    //      $companyInfo = CompanyInfo::first();
         
    //     $quote->load(['client', 'lines.material', 'dxfFiles', 'user']);
        
    //     // Récupérer les infos d'entreprise depuis la base de données
    //     $companyInfo = \App\Helpers\CompanyHelper::forDocuments();
        
    //     $data = [
    //         'quote' => $quote,
    //         'company' => [
    //             'name' => $companyInfo['name'],
    //             'address' => $companyInfo['address'],
    //             'phone' => $companyInfo['phone'],
    //             'phone_1' => $companyInfo['phone_1'], // Nouveau
    //             'email' => $companyInfo['email'],
    //             'website' => $companyInfo['website'],
    //             'logo' => $companyInfo['logo_url'] ? public_path(str_replace('/storage/', 'storage/', $companyInfo['logo_url'])) : public_path('images/logo.png'),
    //             'siret' => $companyInfo['siret'],
    //             // 'tva_number' => $companyInfo['tva_number'],
    //             'tva_rate' => $companyInfo['tva_rate'], // Nouveau
    //         ]
    //     ];
        
    //     $pdf = Pdf::loadView('quotes.pdf', $data);
    //     $pdf->setPaper('A4', 'portrait');
        
    //     return $pdf->stream("Devis_{$quote->quote_number}.pdf");
    // }
    
    public function previewPdf(Quote $quote)
    {
        // $this->authorize('view', $quote);
        
        // Récupérer les infos d'entreprise depuis la base de données
        $companyInfo = CompanyInfo::first(); // Récupère le premier enregistrement
        
        $quote->load(['client', 'lines.material', 'dxfFiles', 'user']);
        
        $data = [
            'quote' => $quote,
            'company' => $companyInfo // Passer l'objet CompanyInfo directement
        ];
        
        $pdf = Pdf::loadView('quotes.pdf', $data);
        $pdf->setPaper('A4', 'portrait');
        
        return $pdf->stream("Devis_{$quote->quote_number}.pdf");
    }

    /**
     * Envoyer le PDF par email au client
     */
    public function sendPdfToClient(Quote $quote)
    {
        // $this->authorize('update', $quote);
        
        if (!$quote->client->email) {
            return back()->with('error', 'Le client n\'a pas d\'adresse email.');
        }
        
        try {
            // Générer le PDF
            $quote->load(['client', 'lines.material', 'dxfFiles', 'user']);
            
            $data = [
                'quote' => $quote,
                'company' => [
                    'name' => config('app.company_name', 'DYM Solutions'),
                    'address' => config('app.company_address', 'Abidjan, Côte d\'Ivoire'),
                    'phone' => config('app.company_phone', '+225 XX XX XX XX'),
                    'email' => config('app.company_email', 'contact@dym-solutions.com'),
                    'logo' => public_path('images/logo.png')
                ]
            ];
            
            $pdf = Pdf::loadView('quotes.pdf', $data);
            $filename = "Devis_{$quote->quote_number}.pdf";
            
            // Envoyer l'email avec le PDF en pièce jointe
            Mail::to($quote->client->email)->send(
                new \App\Mail\QuotePdfMail($quote, $pdf->output(), $filename)
            );
            
            // Mettre à jour le statut si nécessaire
            if ($quote->status === 'definitif') {
                $quote->update([
                    'status' => 'envoye',
                    'sent_at' => now()
                ]);
            }
            
            // Historique
            $quote->histories()->create([
                'action' => 'pdf_sent',
                'description' => "PDF envoyé par email à {$quote->client->email}",
                'user_id' => auth()->id()
            ]);
            
            return back()->with('success', 'Le devis a été envoyé par email au client.');
            
        } catch (\Exception $e) {
            Log::error('Erreur envoi PDF devis: ' . $e->getMessage());
            return back()->with('error', 'Erreur lors de l\'envoi du devis.');
        }
    }
    
    /**
     * Nettoyer le nom de fichier
     */
    private function sanitizeFilename($filename)
    {
        // Remplacer les caractères spéciaux
        $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
        // Éviter les underscores multiples
        $filename = preg_replace('/_+/', '_', $filename);
        // Nettoyer le début et la fin
        return trim($filename, '_');
    }
}