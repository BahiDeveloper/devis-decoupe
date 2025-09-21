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
        Schema::create('quote_lines', function (Blueprint $table) {
            $table->id();
            
            // Références
            $table->foreignId('quote_id')->constrained('quotes')->onDelete('cascade');
            $table->foreignId('material_id')->constrained('materials')->onDelete('restrict');
            
            // Type de ligne - BUSINESS LOGIC CLÉ
            $table->enum('line_type', [
                'sheet_and_cutting',  // Feuille + Découpe (mode DYM fournit)
                'cutting_only'        // Découpe seule (mode client fournit)
            ])->comment('Type de ligne selon qui fournit les feuilles');
            
            // Spécifications techniques
            $table->decimal('thickness_mm', 20, 1)->comment('Épaisseur du matériau en mm');
            $table->integer('quantity')->comment('Quantité de feuilles');
            
            // Pricing détaillé
            $table->decimal('sheet_unit_price', 20, 2)->default(0)->comment('Prix unitaire feuille (si applicable)');
            $table->decimal('cutting_fee', 20, 2)->default(0)->comment('Forfait découpe par feuille');
            $table->decimal('laser_time_per_sheet', 8, 2)->default(0)->comment('Temps laser par feuille (secondes)');
            $table->decimal('laser_cost_per_second', 6, 2)->default(20)->comment('Coût laser par seconde');
            
            // Calculs de ligne
            $table->decimal('sheet_subtotal', 20, 2)->default(0)->comment('Sous-total feuilles');
            $table->decimal('cutting_subtotal', 20, 2)->default(0)->comment('Sous-total découpe');
            $table->decimal('laser_subtotal', 20, 2)->default(0)->comment('Sous-total temps laser');
            $table->decimal('line_total', 20, 2)->default(0)->comment('Total ligne');
            
            // Flags de calcul
            $table->boolean('include_sheet_price')->default(true)->comment('Inclure prix feuille (dépend line_type)');
            $table->boolean('laser_time_confirmed')->default(false)->comment('Temps laser confirmé par analyse DXF');
            
            // Métadonnées
            $table->text('description')->nullable()->comment('Description de la ligne');
            $table->text('technical_notes')->nullable()->comment('Notes techniques');
            $table->json('dimensions')->nullable()->comment('Dimensions pièces (JSON)');
            $table->integer('sort_order')->default(0)->comment('Ordre d\'affichage');
            
            $table->timestamps();

            // Index pour performance
            $table->index(['quote_id', 'sort_order'], 'quote_lines_order_idx');
            $table->index(['quote_id', 'line_type'], 'quote_lines_type_idx');
            $table->index(['material_id', 'thickness_mm'], 'quote_lines_material_thickness_idx');
            $table->index(['quote_id', 'laser_time_confirmed'], 'quote_lines_laser_confirmed_idx');
            $table->index('line_type', 'quote_lines_type_only_idx');
        });

        // Commentaire table
        DB::statement("ALTER TABLE quote_lines COMMENT = 'Lignes détaillées des devis avec logique adaptative selon mode feuilles'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quote_lines');
    }
};