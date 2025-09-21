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
        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique()->comment('Nom du matériau (Acier noir, Galva, Inox 304, Aluminium)');
            $table->string('slug', 100)->unique()->comment('Slug pour URLs et code');
            $table->text('description')->nullable()->comment('Description détaillée du matériau');
            $table->string('color_code', 7)->nullable()->comment('Code couleur hexadécimal pour UI');
            $table->boolean('active')->default(true)->comment('Matériau actif/disponible');
            $table->integer('sort_order')->default(0)->comment('Ordre d\'affichage');
            // $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
            $table->timestamps();

            // Index pour performance
            $table->index(['active', 'sort_order'], 'materials_active_sort_idx');
            $table->index('slug', 'materials_slug_idx');
        });

        // Commentaire table
        DB::statement("ALTER TABLE materials COMMENT = 'Table des matériaux disponibles pour découpe laser'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('materials');
    }
};