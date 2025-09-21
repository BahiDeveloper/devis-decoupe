<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

class DxfFile extends Model
{
    use HasFactory;

    protected $fillable = [
        'quote_id',
        'uploaded_by',
        'filename',
        'original_name',
        'file_path',
        'mime_type',
        'file_size',
        'file_hash',
        'status',
        'laser_time_seconds',
        'total_pieces',
        'total_cutting_length',
        'sheet_utilization_rate',
        'analysis_data',
        'piece_details',
        'analysis_notes',
        'error_message',
        'processor_version',
        'uploaded_at',
        'processing_started_at',
        'processed_at',
        'processing_duration_seconds',
        'is_valid_dxf',
        'requires_preparation',
        'quote_line_id',
        'quality_issues'
    ];

    protected $casts = [
        'file_size' => 'integer',
        'laser_time_seconds' => 'decimal:2',
        'total_pieces' => 'integer',
        'total_cutting_length' => 'decimal:2',
        'sheet_utilization_rate' => 'decimal:2',
        'analysis_data' => 'array',
        'piece_details' => 'array',
        'uploaded_at' => 'datetime',
        'processing_started_at' => 'datetime',
        'processed_at' => 'datetime',
        'processing_duration_seconds' => 'integer',
        'is_valid_dxf' => 'boolean',
        'requires_preparation' => 'boolean'
    ];

    protected $attributes = [
        'status' => 'uploaded',
        'is_valid_dxf' => true,
        'requires_preparation' => false
    ];

    // =============================================================================
    // RELATIONS
    // =============================================================================

    /**
     * Devis associé
     */
    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    /**
     * Utilisateur qui a uploadé
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    // =============================================================================
    // SCOPES
    // =============================================================================

    /**
     * Scope par statut
     */
    public function scopeByStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * Scope pour fichiers traités
     */
    public function scopeProcessed(Builder $query): Builder
    {
        return $query->where('status', 'processed');
    }

    /**
     * Scope pour fichiers en erreur
     */
    public function scopeWithErrors(Builder $query): Builder
    {
        return $query->where('status', 'error');
    }

    /**
     * Scope pour fichiers valides
     */
    public function scopeValid(Builder $query): Builder
    {
        return $query->where('is_valid_dxf', true);
    }

    /**
     * Scope pour recherche
     */
    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->where('original_name', 'like', "%{$search}%")
                    ->orWhere('filename', 'like', "%{$search}%")
                    ->orWhereHas('quote', function ($q) use ($search) {
                        $q->where('quote_number', 'like', "%{$search}%");
                    });
    }

    // =============================================================================
    // ACCESSORS & MUTATORS
    // =============================================================================

    /**
     * Statut lisible
     */
    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'uploaded' => 'Uploadé',
            'processing' => 'En cours d\'analyse',
            'processed' => 'Analysé',
            'error' => 'Erreur',
            'cancelled' => 'Annulé',
            default => ucfirst($this->status)
        };
    }

    /**
     * Taille formatée
     */
    public function getFormattedSizeAttribute(): string
    {
        $bytes = $this->file_size;
        
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return round($bytes / 1024, 2) . ' KB';
        }
        
        return $bytes . ' bytes';
    }

    /**
     * Temps laser formaté
     */
    public function getFormattedLaserTimeAttribute(): string
    {
        if (!$this->laser_time_seconds) return 'Non défini';
        
        $seconds = $this->laser_time_seconds;
        $minutes = floor($seconds / 60);
        $remainingSeconds = $seconds % 60;
        
        if ($minutes > 0) {
            return sprintf('%dm %02ds', $minutes, $remainingSeconds);
        }
        
        return sprintf('%.1fs', $seconds);
    }

    /**
     * Durée de traitement formatée
     */
    public function getFormattedProcessingDurationAttribute(): string
    {
        if (!$this->processing_duration_seconds) return 'N/A';
        
        if ($this->processing_duration_seconds < 60) {
            return $this->processing_duration_seconds . 's';
        }
        
        $minutes = floor($this->processing_duration_seconds / 60);
        $seconds = $this->processing_duration_seconds % 60;
        
        return sprintf('%dm %02ds', $minutes, $seconds);
    }

    /**
     * URL de téléchargement
     */
    public function getDownloadUrlAttribute(): string
    {
        return route('dxf-files.download', $this->id);
    }

    /**
     * Vérifie si le fichier existe physiquement
     */
    public function getFileExistsAttribute(): bool
    {
        return Storage::exists($this->file_path);
    }

    // =============================================================================
    // MÉTHODES MÉTIER
    // =============================================================================

    /**
     * Démarre le traitement du fichier
     */
    public function startProcessing(): void
    {
        $this->status = 'processing';
        $this->processing_started_at = now();
        $this->save();
    }

    /**
     * Marque le traitement comme terminé avec succès
     */
    public function markAsProcessed(array $analysisResults): void
    {
        $this->status = 'processed';
        $this->processed_at = now();
        $this->processing_duration_seconds = now()->diffInSeconds($this->processing_started_at);
        
        // Enregistrer les résultats d'analyse
        $this->laser_time_seconds = $analysisResults['laser_time_seconds'] ?? null;
        $this->total_pieces = $analysisResults['total_pieces'] ?? null;
        $this->total_cutting_length = $analysisResults['total_cutting_length'] ?? null;
        $this->sheet_utilization_rate = $analysisResults['sheet_utilization_rate'] ?? null;
        $this->analysis_data = $analysisResults['analysis_data'] ?? null;
        $this->piece_details = $analysisResults['piece_details'] ?? null;
        $this->analysis_notes = $analysisResults['analysis_notes'] ?? null;
        $this->processor_version = $analysisResults['processor_version'] ?? null;
        
        $this->save();

        // Mettre à jour le devis avec le temps laser
        if ($this->laser_time_seconds) {
            $this->quote->finalizeWithLaserTime($this->laser_time_seconds);
        }
    }

    /**
     * Marque le traitement comme en erreur
     */
    public function markAsError(string $errorMessage): void
    {
        $this->status = 'error';
        $this->processed_at = now();
        $this->processing_duration_seconds = now()->diffInSeconds($this->processing_started_at);
        $this->error_message = $errorMessage;
        $this->save();
    }

    /**
     * Supprime le fichier physique
     */
    public function deleteFile(): bool
    {
        if ($this->file_exists) {
            return Storage::delete($this->file_path);
        }
        
        return true;
    }

    /**
     * Obtient le contenu du fichier
     */
    public function getFileContent(): ?string
    {
        if (!$this->file_exists) return null;
        
        return Storage::get($this->file_path);
    }

    /**
     * Valide le fichier DXF
     */
    public function validateDxfFile(): array
    {
        $errors = [];
        
        if (!$this->file_exists) {
            $errors[] = 'Le fichier n\'existe pas sur le disque';
        }
        
        if ($this->file_size === 0) {
            $errors[] = 'Le fichier est vide';
        }
        
        if ($this->file_size > 50 * 1024 * 1024) { // 50MB
            $errors[] = 'Le fichier est trop volumineux (max 50MB)';
        }
        
        $allowedMimes = ['application/dxf', 'image/vnd.dxf', 'application/octet-stream'];
        if (!in_array($this->mime_type, $allowedMimes)) {
            $errors[] = 'Type de fichier non supporté';
        }
        
        return $errors;
    }

    /**
     * Calcule le hash du fichier
     */
    public function calculateFileHash(): string
    {
        if (!$this->file_exists) return '';
        
        return md5_file(Storage::path($this->file_path));
    }

    /**
     * Vérifie l'intégrité du fichier
     */
    public function verifyIntegrity(): bool
    {
        $currentHash = $this->calculateFileHash();
        return $currentHash === $this->file_hash;
    }

    /**
     * Obtient les statistiques d'analyse
     */
    public function getAnalysisStats(): array
    {
        return [
            'laser_time' => $this->laser_time_seconds,
            'total_pieces' => $this->total_pieces,
            'cutting_length' => $this->total_cutting_length,
            'utilization_rate' => $this->sheet_utilization_rate,
            'processing_time' => $this->processing_duration_seconds,
            'file_size' => $this->file_size,
            'is_valid' => $this->is_valid_dxf,
            'requires_prep' => $this->requires_preparation
        ];
    }

    // =============================================================================
    // MÉTHODES STATIQUES
    // =============================================================================

    /**
     * Crée un nouveau fichier DXF depuis un upload
     */
    public static function createFromUpload($uploadedFile, Quote $quote): self
    {
        $filename = uniqid('dxf_') . '.' . $uploadedFile->getClientOriginalExtension();
        $filePath = $uploadedFile->storeAs('dxf-files', $filename);
        
        return static::create([
            'quote_id' => $quote->id,
            'uploaded_by' => auth()->id(),
            'filename' => $filename,
            'original_name' => $uploadedFile->getClientOriginalName(),
            'file_path' => $filePath,
            'mime_type' => $uploadedFile->getMimeType(),
            'file_size' => $uploadedFile->getSize(),
            'file_hash' => md5_file($uploadedFile->getPathname()),
            'uploaded_at' => now()
        ]);
    }


    // Relation vers la ligne de devis (optionnelle)
    public function quoteLine()
    {
        return $this->belongsTo(QuoteLine::class);
    }


    // Scope pour fichiers par ligne
    public function scopeForLine($query, $lineId)
    {
        return $query->where('quote_line_id', $lineId);
    }

    // Scope pour fichiers globaux du devis
    public function scopeGlobal($query)
    {
        return $query->whereNull('quote_line_id');
    }

    // =============================================================================
    // BOOT METHODS
    // =============================================================================

    protected static function boot()
    {
        parent::boot();

        static::deleting(function ($dxfFile) {
            // Supprimer le fichier physique lors de la suppression du modèle
            $dxfFile->deleteFile();
        });
    }
}