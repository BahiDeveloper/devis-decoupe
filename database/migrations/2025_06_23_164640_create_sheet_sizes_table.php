<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sheet_sizes', function (Blueprint $table) {
            $table->id();
            $table->string('designation'); // Format "1m/2m" ou "2m/3m"
            $table->decimal('width_mm', 10, 1)->nullable(); // Optionnel pour calculs
            $table->decimal('height_mm', 10, 1)->nullable(); // Optionnel pour calculs
            $table->boolean('active')->default(true);
            $table->timestamps();
            
            $table->unique(['designation']); // Évite les doublons de tailles
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sheet_sizes');
    }
};
