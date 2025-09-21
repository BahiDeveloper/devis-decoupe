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
        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            
            // Références
            $table->string('quote_number', 50)->unique()->comment('Numéro de devis auto-généré');
            $table->foreignId('client_id')->constrained('clients')->onDelete('restrict');
            $table->foreignId('user_id')->constrained('users')->comment('Commercial qui a créé le devis');
            
            // Statut et workflow
            $table->enum('status', [
                'brouillon',        // En cours de création
                'provisoire',       // Créé sans temps laser
                // 'en_attente_dxf',   // En attente du fichier DXF
                // 'en_attente_temps', // DXF uploadé, en attente analyse temps,
                'en_cours',
                'definitif',        // Temps laser importé, devis finalisé
                // 'envoye',          // Devis envoyé au client
                // 'accepte',         // Client a accepté
                // 'refuse',          // Client a refusé
                // 'expire',          // Devis expiré
                // 'annule'           // Devis annulé
            ])->default('brouillon');

            // $table->enum('status', [
            //     'brouillon',        // En cours de création
            //     'provisoire',       // Créé sans temps laser
            //     'definitif',        // Temps laser importé, devis finalisé
            // ])->default('brouillon');
            
            // Business logic clé : MODE FEUILLES
            $table->boolean('client_provides_sheets')->default(false)->comment('TRUE = Client fournit feuilles, FALSE = DYM fournit');
            
            // Frais de préparation
            $table->foreignId('preparation_fee_id')->nullable()->constrained('preparation_fees')->onDelete('set null');
            
            // Temps laser
            $table->decimal('laser_time_seconds', 20, 2)->nullable()->comment('Temps laser total en secondes');
            $table->decimal('laser_cost_per_second', 6, 2)->default(20)->comment('Coût par seconde (FCFA)');
            
            // Totaux financiers
            $table->decimal('subtotal_sheets', 20, 2)->default(0)->comment('Sous-total feuilles');
            $table->decimal('subtotal_cutting', 20, 2)->default(0)->comment('Sous-total découpe');
            $table->decimal('subtotal_laser', 20, 2)->default(0)->comment('Sous-total temps laser');
            $table->decimal('preparation_fee_amount', 20, 2)->default(0)->comment('Montant frais préparation');
            $table->decimal('total_ht', 20, 2)->default(0)->comment('Total HT');
            $table->decimal('tva_rate', 5, 2)->default(18)->comment('Taux TVA (%)');
            $table->decimal('tva_amount', 20, 2)->default(0)->comment('Montant TVA');
            $table->decimal('total_ttc', 20, 2)->default(0)->comment('Total TTC');
            
            // Remises et ajustements
            $table->decimal('discount_rate', 5, 2)->default(0)->comment('Taux de remise globale (%)');
            $table->decimal('discount_amount', 20, 2)->default(0)->comment('Montant remise');
            
            // Dates importantes
            $table->datetime('valid_until')->nullable()->comment('Date limite de validité');
            $table->datetime('sent_at')->nullable()->comment('Date d\'envoi au client');
            $table->datetime('accepted_at')->nullable()->comment('Date d\'acceptation client');
            $table->datetime('completed_at')->nullable()->comment('Date de finalisation');
            
            // Informations complémentaires
            $table->text('notes')->nullable()->comment('Notes internes');
            $table->text('client_notes')->nullable()->comment('Notes visibles par le client');
            $table->json('metadata')->nullable()->comment('Données additionnelles (JSON)');
            
            $table->timestamps();

            // Index pour performance
            $table->index(['status', 'created_at'], 'quotes_status_date_idx');
            $table->index(['client_id', 'status'], 'quotes_client_status_idx');
            $table->index(['user_id', 'created_at'], 'quotes_user_date_idx');
            $table->index('quote_number', 'quotes_number_idx');
            $table->index(['client_provides_sheets', 'status'], 'quotes_mode_status_idx');
            $table->index(['valid_until', 'status'], 'quotes_validity_idx');
            $table->index(['sent_at', 'status'], 'quotes_sent_status_idx');
            $table->index('created_at', 'quotes_created_date_idx');
        });

        // Commentaire table
        DB::statement("ALTER TABLE quotes COMMENT = 'Table des devis de découpe laser - cœur métier DYM'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
         // Désactiver les contraintes de clé étrangère
        Schema::disableForeignKeyConstraints();
        
        // Supprimer la table
        Schema::dropIfExists('quotes');
        
        // Réactiver les contraintes
        Schema::enableForeignKeyConstraints();
    }
};