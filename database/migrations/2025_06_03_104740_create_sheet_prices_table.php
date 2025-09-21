<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Créer la table sheet_prices avec contrainte unique sur material_id + thickness_mm + size_id
     * Cette contrainte empêche d'avoir plusieurs prix pour la même combinaison matériau/épaisseur/taille
     */
    public function up(): void
    {
        // Désactiver temporairement les contraintes de clés étrangères
        Schema::disableForeignKeyConstraints();
        
        Schema::create('sheet_prices', function (Blueprint $table) {
            // Structure de base
            $table->id();
            
            // Colonnes pour les relations (sans contraintes pour l'instant)
            $table->unsignedBigInteger('material_id')->comment('ID du matériau');
            $table->unsignedBigInteger('size_id')->comment('ID de la taille de feuille');
            
            // Données techniques
            $table->decimal('thickness_mm', 10, 1)->comment('Épaisseur en millimètres');
            $table->decimal('unit_price', 20, 2)->comment('Prix unitaire de la feuille en FCFA HT');
            
            // Métadonnées
            $table->boolean('active')->default(true)->comment('Prix actif/valide');
            $table->date('effective_from')->default(now())->comment('Date d\'entrée en vigueur');
            $table->date('effective_until')->nullable()->comment('Date de fin de validité');
            $table->text('notes')->nullable()->comment('Notes sur ce prix');
            $table->timestamps();

            // Contrainte d'unicité (matériau + épaisseur + taille)
            $table->unique(['material_id', 'thickness_mm', 'size_id'], 'sheet_prices_unique_combination');
            
            // Index pour performances (sans contraintes FK)
            $table->index(['material_id', 'active'], 'sheet_prices_material_active_idx');
            $table->index(['thickness_mm', 'active'], 'sheet_prices_thickness_active_idx');
            $table->index(['size_id', 'active'], 'sheet_prices_size_active_idx');
            $table->index(['active', 'effective_from', 'effective_until'], 'sheet_prices_validity_idx');
            
            // Index pour les colonnes de relation
            $table->index('material_id', 'sheet_prices_material_idx');
            $table->index('size_id', 'sheet_prices_size_idx');
        });

        // Réactiver les contraintes de clés étrangères
        Schema::enableForeignKeyConstraints();

        // Commentaire descriptif de la table
        DB::statement("ALTER TABLE sheet_prices COMMENT = 'Prix des feuilles par matériau, épaisseur et taille - FK désactivées temporairement'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sheet_prices');
    }
};