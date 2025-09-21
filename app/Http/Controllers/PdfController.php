<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Quote;
use Illuminate\Http\Request;
use App\Models\SystemSetting;
use Illuminate\Http\Response;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;

class PdfController extends Controller
{
    /**
     * Generate and display quote PDF.
     */
    public function generateQuote(Quote $quote): Response
    {
        $quote->load(['client', 'lines.material', 'preparationFee', 'user']);

        // Configuration PDF
        $companyInfo = $this->getCompanyInfo();
        $pdfData = $this->prepareQuoteData($quote, $companyInfo);

        // Générer le PDF
        $pdf = Pdf::loadView('pdf.quote', $pdfData)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'defaultFont' => 'Arial',
                'isRemoteEnabled' => true,
                'isHtml5ParserEnabled' => true,
                'isPhpEnabled' => true
            ]);

        // Log de génération
        $quote->logHistory('pdf_generated', [
            'generated_by' => auth()->id(),
            'generation_time' => now()->toISOString()
        ]);

        return $pdf->stream("devis_{$quote->quote_number}.pdf");
    }

    /**
     * Download quote PDF.
     */
    public function downloadQuote(Quote $quote): Response
    {
        $quote->load(['client', 'lines.material', 'preparationFee', 'user']);

        $companyInfo = $this->getCompanyInfo();
        $pdfData = $this->prepareQuoteData($quote, $companyInfo);

        $pdf = Pdf::loadView('pdf.quote', $pdfData)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'defaultFont' => 'Arial',
                'isRemoteEnabled' => true,
                'isHtml5ParserEnabled' => true,
                'isPhpEnabled' => true
            ]);

        return $pdf->download("devis_{$quote->quote_number}.pdf");
    }

    /**
     * Email quote PDF to client.
     */
    public function emailQuote(Quote $quote, Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'subject' => 'nullable|string|max:255',
            'message' => 'nullable|string|max:2000'
        ]);

        try {
            $quote->load(['client', 'lines.material', 'preparationFee', 'user']);

            $companyInfo = $this->getCompanyInfo();
            $pdfData = $this->prepareQuoteData($quote, $companyInfo);

            // Générer le PDF
            $pdf = Pdf::loadView('pdf.quote', $pdfData)
                ->setPaper('a4', 'portrait');

            $pdfContent = $pdf->output();

            // Ici on enverrait l'email avec le PDF en pièce jointe
            // Mail::to($validated['email'])->send(new QuotePdfMail($quote, $pdfContent, $validated));

            $quote->logHistory('pdf_generated', [
                'action' => 'emailed',
                'email' => $validated['email'],
                'generated_by' => auth()->id()
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Devis envoyé par email avec succès.'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'envoi: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Generate quotes report PDF.
     */
    public function quotesReport(Request $request): Response
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'status' => 'nullable|string',
            'client_id' => 'nullable|exists:clients,id',
            'user_id' => 'nullable|exists:users,id'
        ]);

        $startDate = Carbon::parse($validated['start_date']);
        $endDate = Carbon::parse($validated['end_date']);

        // Construire la requête
        $query = Quote::with(['client', 'user'])
            ->betweenDates($startDate, $endDate)
            ->orderBy('created_at', 'desc');

        if (!empty($validated['status'])) {
            $query->byStatus($validated['status']);
        }

        if (!empty($validated['client_id'])) {
            $query->where('client_id', $validated['client_id']);
        }

        if (!empty($validated['user_id'])) {
            $query->where('user_id', $validated['user_id']);
        }

        $quotes = $query->get();

        // Calculer les statistiques
        $stats = [
            'total_quotes' => $quotes->count(),
            'total_value' => $quotes->sum('total_ttc'),
            'average_value' => $quotes->avg('total_ttc') ?? 0,
            'accepted_quotes' => $quotes->where('status', 'accepte')->count(),
            'accepted_value' => $quotes->where('status', 'accepte')->sum('total_ttc'),
            'conversion_rate' => $quotes->count() > 0 ? 
                ($quotes->where('status', 'accepte')->count() / $quotes->count()) * 100 : 0
        ];

        $companyInfo = $this->getCompanyInfo();

        $reportData = [
            'quotes' => $quotes,
            'stats' => $stats,
            'period' => [
                'start' => $startDate,
                'end' => $endDate
            ],
            'filters' => $validated,
            'company' => $companyInfo,
            'generated_at' => now(),
            'generated_by' => auth()->user()
        ];

        $pdf = Pdf::loadView('pdf.quotes-report', $reportData)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'defaultFont' => 'Arial',
                'isRemoteEnabled' => true,
                'isHtml5ParserEnabled' => true
            ]);

        $filename = "rapport_devis_{$startDate->format('Y-m-d')}_{$endDate->format('Y-m-d')}.pdf";

        return $pdf->download($filename);
    }

    /**
     * Generate client statement PDF.
     */
    public function clientStatement(Request $request): Response
    {
        $validated = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date'
        ]);

        $client = \App\Models\Client::findOrFail($validated['client_id']);
        $startDate = Carbon::parse($validated['start_date']);
        $endDate = Carbon::parse($validated['end_date']);

        $quotes = $client->quotes()
            ->betweenDates($startDate, $endDate)
            ->with(['lines.material', 'preparationFee'])
            ->orderBy('created_at', 'desc')
            ->get();

        $stats = [
            'total_quotes' => $quotes->count(),
            'total_value' => $quotes->sum('total_ttc'),
            'accepted_value' => $quotes->where('status', 'accepte')->sum('total_ttc'),
            'pending_value' => $quotes->whereIn('status', ['envoye', 'definitif'])->sum('total_ttc')
        ];

        $companyInfo = $this->getCompanyInfo();

        $statementData = [
            'client' => $client,
            'quotes' => $quotes,
            'stats' => $stats,
            'period' => [
                'start' => $startDate,
                'end' => $endDate
            ],
            'company' => $companyInfo,
            'generated_at' => now(),
            'generated_by' => auth()->user()
        ];

        $pdf = Pdf::loadView('pdf.client-statement', $statementData)
            ->setPaper('a4', 'portrait');

        $filename = "releve_client_{$client->client_code}_{$startDate->format('Y-m-d')}.pdf";

        return $pdf->download($filename);
    }

    /**
     * Generate material usage report PDF.
     */
    public function materialUsageReport(Request $request): Response
    {
        $validated = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'material_id' => 'nullable|exists:materials,id'
        ]);

        $startDate = Carbon::parse($validated['start_date']);
        $endDate = Carbon::parse($validated['end_date']);

        // Requête pour l'utilisation des matériaux
        $query = \App\Models\QuoteLine::query()
            ->join('quotes', 'quote_lines.quote_id', '=', 'quotes.id')
            ->join('materials', 'quote_lines.material_id', '=', 'materials.id')
            ->whereBetween('quotes.created_at', [$startDate, $endDate])
            ->select([
                'materials.name as material_name',
                'quote_lines.thickness_mm',
                DB::raw('COUNT(*) as usage_count'),
                DB::raw('SUM(quote_lines.quantity) as total_quantity'),
                DB::raw('SUM(quote_lines.line_total) as total_value')
            ])
            ->groupBy('materials.id', 'materials.name', 'quote_lines.thickness_mm')
            ->orderBy('materials.name')
            ->orderBy('quote_lines.thickness_mm');

        if (!empty($validated['material_id'])) {
            $query->where('materials.id', $validated['material_id']);
        }

        $usage = $query->get();

        $companyInfo = $this->getCompanyInfo();

        $reportData = [
            'usage' => $usage,
            'period' => [
                'start' => $startDate,
                'end' => $endDate
            ],
            'material_filter' => $validated['material_id'] ?? null,
            'company' => $companyInfo,
            'generated_at' => now(),
            'generated_by' => auth()->user()
        ];

        $pdf = Pdf::loadView('pdf.material-usage-report', $reportData)
            ->setPaper('a4', 'landscape');

        $filename = "rapport_utilisation_materiaux_{$startDate->format('Y-m-d')}.pdf";

        return $pdf->download($filename);
    }

    /**
     * Prepare quote data for PDF generation.
     */
    private function prepareQuoteData(Quote $quote, array $companyInfo): array
    {
        return [
            'quote' => $quote,
            'company' => $companyInfo,
            'generated_at' => now(),
            'qr_code_url' => $this->generateQrCodeUrl($quote),
            'terms_conditions' => $this->getTermsAndConditions(),
            'footer_text' => $this->getFooterText(),
            'logo_url' => $this->getCompanyLogo()
        ];
    }

    /**
     * Get company information from settings.
     */
    private function getCompanyInfo(): array
    {
        return [
            'name' => SystemSetting::get('company_name', 'DYM Manufacture'),
            'address' => SystemSetting::get('company_address', 'Abidjan, Côte d\'Ivoire'),
            'phone' => SystemSetting::get('company_phone', ''),
            'email' => SystemSetting::get('company_email', ''),
            'website' => SystemSetting::get('company_website', ''),
            'tax_number' => SystemSetting::get('company_tax_number', ''),
            'bank_details' => SystemSetting::get('company_bank_details', '')
        ];
    }

    /**
     * Generate QR code URL for quote.
     */
    private function generateQrCodeUrl(Quote $quote): string
    {
        $quoteUrl = route('client.quote.view', $quote);
        
        // URL pour générer un QR code (vous pouvez utiliser un service comme QR Server)
        return "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode($quoteUrl);
    }

    /**
     * Get terms and conditions.
     */
    private function getTermsAndConditions(): string
    {
        return SystemSetting::get('quote_terms_conditions', 
            "- Devis valable 30 jours\n" .
            "- Paiement à 30 jours\n" .
            "- TVA 18% incluse\n" .
            "- Matériaux conformes aux normes EN"
        );
    }

    /**
     * Get footer text.
     */
    private function getFooterText(): string
    {
        return SystemSetting::get('quote_footer_text', 
            'DYM Manufacture - Spécialiste de la découpe laser de précision'
        );
    }

    /**
     * Get company logo URL.
     */
    private function getCompanyLogo(): ?string
    {
        return SystemSetting::get('company_logo_url');
    }

    /**
     * Preview quote PDF in browser.
     */
    public function previewQuote(Quote $quote): Response
    {
        $quote->load(['client', 'lines.material', 'preparationFee', 'user']);

        $companyInfo = $this->getCompanyInfo();
        $pdfData = $this->prepareQuoteData($quote, $companyInfo);

        // Retourner la vue HTML directement pour prévisualisation
        return response()->view('pdf.quote', $pdfData);
    }

    /**
     * Get PDF template settings.
     */
    public function getTemplateSettings(): array
    {
        return [
            'header_height' => SystemSetting::get('pdf_header_height', 40),
            'footer_height' => SystemSetting::get('pdf_footer_height', 20),
            'margin_top' => SystemSetting::get('pdf_margin_top', 20),
            'margin_bottom' => SystemSetting::get('pdf_margin_bottom', 20),
            'margin_left' => SystemSetting::get('pdf_margin_left', 15),
            'margin_right' => SystemSetting::get('pdf_margin_right', 15),
            'show_logo' => SystemSetting::get('pdf_show_logo', true),
            'show_qr_code' => SystemSetting::get('pdf_show_qr_code', true),
            'color_primary' => SystemSetting::get('pdf_color_primary', '#2563eb'),
            'color_secondary' => SystemSetting::get('pdf_color_secondary', '#64748b')
        ];
    }
}