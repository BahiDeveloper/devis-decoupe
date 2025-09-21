<?php

namespace App\Http\Controllers;

use App\Models\DxfFile;
use App\Models\Quote;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class DxfFileController extends Controller
{
    /**
     * Display a listing of DXF files.
     */
    public function index(Request $request): View
    {
        $query = DxfFile::with(['quote.client', 'uploader'])
            ->orderBy('uploaded_at', 'desc');

        // Filtres
        if ($request->filled('status')) {
            $query->byStatus($request->status);
        }

        if ($request->filled('quote_id')) {
            $query->where('quote_id', $request->quote_id);
        }

        if ($request->filled('search')) {
            $query->search($request->search);
        }

        if ($request->filled('date_from') && $request->filled('date_to')) {
            $query->whereBetween('uploaded_at', [
                $request->date_from,
                $request->date_to
            ]);
        }

        $dxfFiles = $query->paginate(20)->withQueryString();

        // Statistiques
        $stats = [
            'total_files' => DxfFile::count(),
            'processed_files' => DxfFile::processed()->count(),
            'error_files' => DxfFile::withErrors()->count(),
            'average_processing_time' => DxfFile::processed()
                ->whereNotNull('processing_duration_seconds')
                ->avg('processing_duration_seconds') ?? 0,
            'total_laser_time' => DxfFile::processed()
                ->sum('laser_time_seconds'),
            'success_rate' => $this->calculateSuccessRate()
        ];

        $statuses = [
            'uploaded' => 'Uploadé',
            'processing' => 'En cours d\'analyse',
            'processed' => 'Analysé',
            'error' => 'Erreur',
            'cancelled' => 'Annulé'
        ];

        return view('dxf-files.index', compact('dxfFiles', 'stats', 'statuses'));
    }

    /**
     * Display the specified DXF file.
     */
    public function show(DxfFile $dxfFile): View
    {
        $dxfFile->load(['quote.client', 'uploader']);

        return view('dxf-files.show', compact('dxfFile'));
    }

    /**
     * Upload DXF file for a quote.
     */
    public function upload(Quote $quote, Request $request): JsonResponse
    {
        if (!$quote->can_receive_dxf) {
            return response()->json([
                'success' => false,
                'message' => 'Ce devis ne peut pas recevoir de fichier DXF.'
            ], 400);
        }

        $validated = $request->validate([
            'file' => 'required|file|mimes:dxf,dwg|max:51200', // 50MB max
            'description' => 'nullable|string|max:500'
        ]);

        try {
            $uploadedFile = $request->file('file');
            
            // Vérifications de sécurité
            $securityCheck = $this->performSecurityChecks($uploadedFile);
            if (!$securityCheck['safe']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Fichier non autorisé: ' . $securityCheck['reason']
                ], 400);
            }

            // Créer l'enregistrement DXF
            $dxfFile = DxfFile::createFromUpload($uploadedFile, $quote);

            // Mettre à jour le statut du devis
            if ($quote->status === 'provisoire') {
                $quote->update(['status' => 'en_attente_temps']);
            }

            // Déclencher l'analyse en arrière-plan
            $this->triggerAnalysis($dxfFile);

            return response()->json([
                'success' => true,
                'message' => 'Fichier DXF uploadé avec succès. Analyse en cours...',
                'dxf_file' => [
                    'id' => $dxfFile->id,
                    'filename' => $dxfFile->original_name,
                    'size' => $dxfFile->formatted_size,
                    'status' => $dxfFile->status_label,
                    'uploaded_at' => $dxfFile->uploaded_at->format('d/m/Y H:i')
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur upload DXF', [
                'quote_id' => $quote->id,
                'user_id' => auth()->id(),
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'upload: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Download DXF file.
     */
    public function download(DxfFile $dxfFile)
    {
        if (!$dxfFile->file_exists) {
            return back()->with('error', 'Le fichier n\'existe plus sur le serveur.');
        }

        // Vérifier l'intégrité
        if (!$dxfFile->verifyIntegrity()) {
            return back()->with('error', 'Le fichier semble corrompu.');
        }

        return Storage::download($dxfFile->file_path, $dxfFile->original_name);
    }

    /**
     * Process DXF file (trigger analysis).
     */
    public function process(DxfFile $dxfFile): JsonResponse
    {
        if ($dxfFile->status !== 'uploaded') {
            return response()->json([
                'success' => false,
                'message' => 'Ce fichier ne peut pas être traité dans son état actuel.'
            ], 400);
        }

        try {
            $this->triggerAnalysis($dxfFile);

            return response()->json([
                'success' => true,
                'message' => 'Analyse du fichier DXF démarrée.'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du démarrage de l\'analyse: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cancel DXF file processing.
     */
    public function cancel(DxfFile $dxfFile): JsonResponse
    {
        if (!in_array($dxfFile->status, ['uploaded', 'processing'])) {
            return response()->json([
                'success' => false,
                'message' => 'Impossible d\'annuler ce fichier.'
            ], 400);
        }

        try {
            $dxfFile->update(['status' => 'cancelled']);

            return response()->json([
                'success' => true,
                'message' => 'Traitement du fichier annulé.'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'annulation: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show analysis results.
     */
    public function analysis(DxfFile $dxfFile): View
    {
        if ($dxfFile->status !== 'processed') {
            return redirect()
                ->route('dxf-files.show', $dxfFile)
                ->with('error', 'Ce fichier n\'a pas encore été analysé.');
        }

        $dxfFile->load(['quote.client']);

        return view('dxf-files.analysis', compact('dxfFile'));
    }

    /**
     * Remove the specified DXF file.
     */
    public function destroy(DxfFile $dxfFile): RedirectResponse
    {
        try {
            // Vérifier si on peut supprimer
            if ($dxfFile->status === 'processed' && $dxfFile->quote->is_finalized) {
                return back()->with('error', 
                    'Impossible de supprimer ce fichier car le devis est finalisé.');
            }

            $filename = $dxfFile->original_name;
            $dxfFile->delete(); // Le fichier physique sera supprimé par le boot method

            return redirect()
                ->route('dxf-files.index')
                ->with('success', "Fichier '{$filename}' supprimé avec succès.");

        } catch (\Exception $e) {
            return back()->with('error', 'Erreur lors de la suppression: ' . $e->getMessage());
        }
    }

    /**
     * Batch processing of DXF files.
     */
    public function batchProcess(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file_ids' => 'required|array|min:1',
            'file_ids.*' => 'exists:dxf_files,id',
            'action' => 'required|in:process,cancel,delete'
        ]);

        try {
            $files = DxfFile::whereIn('id', $validated['file_ids'])->get();
            $processed = 0;

            foreach ($files as $file) {
                switch ($validated['action']) {
                    case 'process':
                        if ($file->status === 'uploaded') {
                            $this->triggerAnalysis($file);
                            $processed++;
                        }
                        break;

                    case 'cancel':
                        if (in_array($file->status, ['uploaded', 'processing'])) {
                            $file->update(['status' => 'cancelled']);
                            $processed++;
                        }
                        break;

                    case 'delete':
                        if (!($file->status === 'processed' && $file->quote->is_finalized)) {
                            $file->delete();
                            $processed++;
                        }
                        break;
                }
            }

            return response()->json([
                'success' => true,
                'message' => "{$processed} fichier(s) traité(s)."
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors du traitement: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get upload progress for AJAX.
     */
    public function uploadProgress(Request $request): JsonResponse
    {
        $sessionId = $request->input('session_id');
        
        // Ici on pourrait implémenter un suivi de progression d'upload
        // Pour le moment, on retourne un statut simple
        
        return response()->json([
            'status' => 'uploading',
            'progress' => 75, // Exemple
            'message' => 'Upload en cours...'
        ]);
    }

    /**
     * Webhook pour recevoir les résultats d'analyse externe.
     */
    public function analysisWebhook(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file_id' => 'required|exists:dxf_files,id',
            'status' => 'required|in:processed,error',
            'laser_time_seconds' => 'nullable|numeric|min:0',
            'total_pieces' => 'nullable|integer|min:0',
            'total_cutting_length' => 'nullable|numeric|min:0',
            'sheet_utilization_rate' => 'nullable|numeric|min:0|max:100',
            'analysis_data' => 'nullable|array',
            'piece_details' => 'nullable|array',
            'error_message' => 'nullable|string',
            'processor_version' => 'nullable|string'
        ]);

        try {
            $dxfFile = DxfFile::find($validated['file_id']);

            if ($validated['status'] === 'processed') {
                $dxfFile->markAsProcessed([
                    'laser_time_seconds' => $validated['laser_time_seconds'],
                    'total_pieces' => $validated['total_pieces'],
                    'total_cutting_length' => $validated['total_cutting_length'],
                    'sheet_utilization_rate' => $validated['sheet_utilization_rate'],
                    'analysis_data' => $validated['analysis_data'],
                    'piece_details' => $validated['piece_details'],
                    'processor_version' => $validated['processor_version']
                ]);
            } else {
                $dxfFile->markAsError($validated['error_message'] ?? 'Erreur inconnue');
            }

            return response()->json(['success' => true]);

        } catch (\Exception $e) {
            Log::error('Erreur webhook analyse DXF', [
                'file_id' => $validated['file_id'],
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Perform security checks on uploaded file.
     */
    private function performSecurityChecks($uploadedFile): array
    {
        // Vérifier la taille
        if ($uploadedFile->getSize() > 50 * 1024 * 1024) { // 50MB
            return ['safe' => false, 'reason' => 'Fichier trop volumineux (max 50MB)'];
        }

        // Vérifier l'extension
        $allowedExtensions = ['dxf', 'dwg'];
        $extension = strtolower($uploadedFile->getClientOriginalExtension());
        if (!in_array($extension, $allowedExtensions)) {
            return ['safe' => false, 'reason' => 'Type de fichier non autorisé'];
        }

        // Vérifier le contenu (signature de fichier)
        $fileContent = file_get_contents($uploadedFile->getPathname());
        if (empty($fileContent)) {
            return ['safe' => false, 'reason' => 'Fichier vide ou corrompu'];
        }

        // Vérification basique du contenu DXF
        if ($extension === 'dxf') {
            if (!str_contains($fileContent, 'SECTION') || !str_contains($fileContent, 'ENTITIES')) {
                return ['safe' => false, 'reason' => 'Fichier DXF invalide'];
            }
        }

        return ['safe' => true];
    }

    /**
     * Trigger DXF analysis.
     */
    private function triggerAnalysis(DxfFile $dxfFile): void
    {
        $dxfFile->startProcessing();

        // Ici on pourrait déclencher l'analyse avec:
        // 1. Un job en arrière-plan
        // 2. Un appel API vers un service externe
        // 3. Un processus local d'analyse
        
        // Pour la démo, on simule avec un job
        // dispatch(new AnalyzeDxfFileJob($dxfFile));

        // Simulation d'analyse immédiate pour les tests
        if (app()->environment('local')) {
            $this->simulateAnalysis($dxfFile);
        }
    }

    /**
     * Simulate DXF analysis for testing.
     */
    private function simulateAnalysis(DxfFile $dxfFile): void
    {
        // Simulation de résultats d'analyse
        $simulatedResults = [
            'laser_time_seconds' => rand(120, 1800), // 2 à 30 minutes
            'total_pieces' => rand(1, 20),
            'total_cutting_length' => rand(500, 5000), // mm
            'sheet_utilization_rate' => rand(60, 95), // %
            'analysis_data' => [
                'complexity' => 'medium',
                'optimal_speed' => rand(500, 1500), // mm/min
                'estimated_material_cost' => rand(15000, 75000)
            ],
            'piece_details' => [
                ['shape' => 'rectangle', 'dimensions' => '100x50mm'],
                ['shape' => 'circle', 'diameter' => '30mm']
            ],
            'processor_version' => '1.0.0-demo'
        ];

        // Délai de simulation
        sleep(2);

        $dxfFile->markAsProcessed($simulatedResults);
    }

    /**
     * Calculate success rate for statistics.
     */
    private function calculateSuccessRate(): float
    {
        $total = DxfFile::count();
        if ($total === 0) return 0;

        $processed = DxfFile::processed()->count();
        return ($processed / $total) * 100;
    }

    /**
     * Get file analysis summary for API.
     */
    public function getAnalysisSummary(DxfFile $dxfFile): JsonResponse
    {
        if ($dxfFile->status !== 'processed') {
            return response()->json([
                'success' => false,
                'message' => 'Fichier non analysé'
            ], 400);
        }

        return response()->json([
            'success' => true,
            'data' => $dxfFile->getAnalysisStats()
        ]);
    }

    /**
     * Retry failed analysis.
     */
    public function retryAnalysis(DxfFile $dxfFile): JsonResponse
    {
        if ($dxfFile->status !== 'error') {
            return response()->json([
                'success' => false,
                'message' => 'Ce fichier n\'est pas en erreur'
            ], 400);
        }

        try {
            $dxfFile->update([
                'status' => 'uploaded',
                'error_message' => null,
                'processed_at' => null
            ]);

            $this->triggerAnalysis($dxfFile);

            return response()->json([
                'success' => true,
                'message' => 'Nouvelle analyse démarrée'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur: ' . $e->getMessage()
            ], 500);
        }
    }
}