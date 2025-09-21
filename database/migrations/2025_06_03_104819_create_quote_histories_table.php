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
        Schema::create('quote_histories', function (Blueprint $table) {
            $table->id();
            
            // Références
            $table->foreignId('quote_id')->constrained('quotes')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->comment('Utilisateur qui a effectué l\'action');
            
            // Type d'action
            $table->enum('action', [
                'created',              // Devis créé
                'updated',              // Devis modifié
                'status_changed',       // Changement de statut
                'line_added',           // Ligne ajoutée
                'line_updated',         // Ligne modifiée
                'line_removed',         // Ligne supprimée
                'dxf_uploaded',         // Fichier DXF uploadé
                'laser_time_imported',  // Temps laser importé
                'pricing_updated',      // Tarifs mis à jour
                'sent_to_client',       // Envoyé au client
                'client_response',      // Réponse client
                'pdf_generated',        // PDF généré
                'exported',             // Données exportées
                'cancelled',            // Devis annulé
                'archived',              // Devis archivé
                'deleted'              // Devis supprimé
                
            ])->comment('Type d\'action effectuée');
            
            // Données de changement
            $table->string('old_status', 50)->nullable()->comment('Ancien statut (si changement)');
            $table->string('new_status', 50)->nullable()->comment('Nouveau statut (si changement)');
            $table->decimal('old_total', 12, 2)->nullable()->comment('Ancien total (si modification prix)');
            $table->decimal('new_total', 12, 2)->nullable()->comment('Nouveau total (si modification prix)');
            
            // Détails complets
            $table->json('old_values')->nullable()->comment('Anciennes valeurs (JSON complet)');
            $table->json('new_values')->nullable()->comment('Nouvelles valeurs (JSON complet)');
            $table->json('changed_fields')->nullable()->comment('Champs modifiés uniquement');
            
            // Contexte et métadonnées
            $table->text('description')->comment('Description lisible de l\'action');
            $table->text('notes')->nullable()->comment('Notes supplémentaires');
            $table->string('ip_address', 45)->nullable()->comment('Adresse IP de l\'utilisateur');
            $table->string('user_agent', 500)->nullable()->comment('User agent du navigateur');
            $table->json('request_data')->nullable()->comment('Données de la requête (JSON)');
            
            // Informations système
            $table->string('application_version', 20)->nullable()->comment('Version de l\'application');
            $table->boolean('is_automated')->default(false)->comment('Action automatisée (non manuelle)');
            $table->string('automation_source', 100)->nullable()->comment('Source de l\'automatisation');
            
            $table->timestamps();

            // Index pour performance et audit
            $table->index(['quote_id', 'created_at'], 'quote_histories_quote_date_idx');
            $table->index(['user_id', 'created_at'], 'quote_histories_user_date_idx');
            $table->index(['action', 'created_at'], 'quote_histories_action_date_idx');
            $table->index(['old_status', 'new_status'], 'quote_histories_status_change_idx');
            $table->index(['is_automated', 'action'], 'quote_histories_automation_idx');
            $table->index('created_at', 'quote_histories_date_only_idx');
        });

        // Commentaire table
        DB::statement("ALTER TABLE quote_histories COMMENT = 'Historique complet des modifications des devis pour audit et traçabilité'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quote_histories');
    }
};