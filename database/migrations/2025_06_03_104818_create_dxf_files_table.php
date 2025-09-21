<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('dxf_files', function (Blueprint $table) {
            $table->id();
            
            // Références
            $table->foreignId('quote_id')->constrained('quotes')->onDelete('cascade');
            $table->foreignId('uploaded_by')->constrained('users')->comment('Utilisateur qui a uploadé');
            
            // Informations fichier
            $table->string('filename', 255)->comment('Nom de fichier stocké');
            $table->string('original_name', 255)->comment('Nom original du fichier');
            $table->string('file_path', 500)->comment('Chemin complet vers le fichier');
            $table->string('mime_type', 100)->comment('Type MIME du fichier');
            $table->bigInteger('file_size')->comment('Taille du fichier en octets');
            $table->string('file_hash', 64)->comment('Hash MD5 pour vérification intégrité');
            
            // Statut de traitement
            $table->enum('status', [
                'uploaded',     // Fichier uploadé, en attente
                'processing',   // En cours d\'analyse
                'processed',    // Analysé avec succès
                'error',        // Erreur lors de l\'analyse
                'cancelled'     // Traitement annulé
            ])->default('uploaded');
            
            // Résultats d'analyse
            $table->decimal('laser_time_seconds', 10, 2)->nullable()->comment('Temps laser calculé (secondes)');
            $table->integer('total_pieces')->nullable()->comment('Nombre total de pièces');
            $table->decimal('total_cutting_length', 10, 2)->nullable()->comment('Longueur totale de coupe (mm)');
            $table->decimal('sheet_utilization_rate', 5, 2)->nullable()->comment('Taux d\'utilisation feuille (%)');
            
            // Métadonnées d'analyse
            $table->json('analysis_data')->nullable()->comment('Données détaillées d\'analyse (JSON)');
            $table->json('piece_details')->nullable()->comment('Détails des pièces (JSON)');
            $table->text('analysis_notes')->nullable()->comment('Notes d\'analyse');
            $table->text('error_message')->nullable()->comment('Message d\'erreur si échec');
            
            // Informations de traitement
            $table->string('processor_version', 50)->nullable()->comment('Version du logiciel d\'analyse');
            $table->datetime('uploaded_at')->comment('Date/heure d\'upload');
            $table->datetime('processing_started_at')->nullable()->comment('Début du traitement');
            $table->datetime('processed_at')->nullable()->comment('Fin du traitement');
            $table->integer('processing_duration_seconds')->nullable()->comment('Durée de traitement (secondes)');
            
            // Validation et qualité
            $table->boolean('is_valid_dxf')->default(true)->comment('Fichier DXF valide');
            $table->boolean('requires_preparation')->default(false)->comment('Nécessite préparation supplémentaire');
            $table->text('quality_issues')->nullable()->comment('Problèmes de qualité détectés');
            
            $table->foreignId('quote_line_id')->nullable()->constrained('quote_lines')->onDelete('cascade')->comment('Ligne de devis spécifique (NULL = fichier global)');

            $table->timestamps();

            // Index pour performance
            $table->index(['quote_id', 'status'], 'dxf_files_quote_status_idx');
            $table->index(['status', 'uploaded_at'], 'dxf_files_status_date_idx');
            $table->index('uploaded_by', 'dxf_files_uploader_idx');
            $table->index(['processed_at', 'status'], 'dxf_files_processed_idx');
            $table->index('file_hash', 'dxf_files_hash_idx');
            $table->index(['is_valid_dxf', 'status'], 'dxf_files_validity_idx');
            $table->index('quote_line_id', 'dxf_files_quote_line_idx');

        });

        // Commentaire table
        DB::statement("ALTER TABLE dxf_files COMMENT = 'Fichiers DXF uploadés avec métadonnées d\'analyse temps laser'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dxf_files');
    }
};