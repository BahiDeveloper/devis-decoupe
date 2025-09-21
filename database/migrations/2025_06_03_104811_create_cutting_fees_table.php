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
        Schema::create('cutting_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_id')->constrained('materials')->onDelete('cascade');
            $table->decimal('thickness_from', 10, 1)->comment('Épaisseur minimum (mm)');
            $table->decimal('thickness_to', 10, 1)->nullable()->comment('Épaisseur maximum (mm)');
            // $table->decimal('fee_amount', 10, 2)->comment('Forfait découpe en FCFA HT');
            $table->decimal('fee_amount', 20, 2)->comment('Forfait découpe en FCFA HT');
            $table->boolean('active')->default(true)->comment('Forfait actif');
            $table->date('effective_from')->default(now())->comment('Date d\'entrée en vigueur');
            $table->date('effective_until')->nullable()->comment('Date de fin de validité');
            $table->text('notes')->nullable()->comment('Notes sur ce forfait');
            // $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
            $table->timestamps();

            // Contraintes
           
            
            // Index pour performance - recherche par matériau et épaisseur
            $table->index(['material_id', 'thickness_from', 'thickness_to', 'active'], 'cutting_fees_range_lookup_idx');
            $table->index(['active', 'effective_from', 'effective_until'], 'cutting_fees_validity_idx');
            $table->index(['thickness_from', 'thickness_to'], 'cutting_fees_thickness_range_idx');
        });
       DB::statement('ALTER TABLE cutting_fees ADD CONSTRAINT chk_thickness_range CHECK (thickness_to >= thickness_from)');



        // Commentaire table
        DB::statement("ALTER TABLE cutting_fees COMMENT = 'Forfaits de découpe par matériau et plage d\'épaisseur'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cutting_fees');
    }
};