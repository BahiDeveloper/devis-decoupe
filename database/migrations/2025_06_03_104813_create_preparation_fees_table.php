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
        Schema::create('preparation_fees', function (Blueprint $table) {
            $table->id();
            $table->string('level', 50)->unique()->comment('Niveau de préparation (ready, adjustment, vectorization)');
            $table->string('display_name', 100)->nullable()->comment('Nom d\'affichage');
            $table->text('description')->nullable()->comment('Description détaillée du type de préparation');
            $table->decimal('fee_amount', 20, 2)->comment('Montant en FCFA HT');
            $table->boolean('active')->default(true)->comment('Frais actif');
            $table->integer('sort_order')->default(0)->comment('Ordre d\'affichage');
            $table->date('effective_from')->default(now())->comment('Date d\'entrée en vigueur');
            $table->date('effective_until')->nullable()->comment('Date de fin de validité');
            // $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
            $table->timestamps();

            // Index pour performance
            $table->index(['active', 'sort_order'], 'prep_fees_active_sort_idx');
            $table->index(['active', 'effective_from', 'effective_until'], 'prep_fees_validity_idx');
            $table->index('level', 'prep_fees_level_idx');
        });

        // Commentaire table
        DB::statement("ALTER TABLE preparation_fees COMMENT = 'Frais de préparation des fichiers DXF'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('preparation_fees');
    }
};