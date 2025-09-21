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
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            
            // Clé de configuration
            $table->string('key', 100)->unique()->comment('Clé unique du paramètre');
            $table->string('category', 50)->comment('Catégorie du paramètre');
            $table->string('display_name', 150)->comment('Nom d\'affichage');
            $table->text('description')->nullable()->comment('Description du paramètre');
            
            // Valeur et type
            $table->text('value')->nullable()->comment('Valeur du paramètre');
            $table->enum('type', [
                'string',
                'integer', 
                'decimal',
                'boolean',
                'json',
                'date',
                'datetime',
                'email',
                'url',
                'file_path'
            ])->comment('Type de données');
            
            // Validation et contraintes
            $table->text('validation_rules')->nullable()->comment('Règles de validation Laravel');
            $table->text('allowed_values')->nullable()->comment('Valeurs autorisées (JSON array)');
            $table->string('default_value', 500)->nullable()->comment('Valeur par défaut');
            $table->boolean('is_required')->default(false)->comment('Paramètre obligatoire');
            
            // Sécurité et accès
            $table->boolean('is_encrypted')->default(false)->comment('Valeur chiffrée');
            $table->boolean('is_public')->default(false)->comment('Visible côté frontend');
            $table->string('required_permission', 100)->nullable()->comment('Permission requise pour modification');
            
            // Métadonnées
            $table->boolean('is_system')->default(false)->comment('Paramètre système (non modifiable)');
            $table->boolean('requires_restart')->default(false)->comment('Nécessite redémarrage application');
            $table->integer('sort_order')->default(0)->comment('Ordre d\'affichage');
            $table->text('help_text')->nullable()->comment('Texte d\'aide');
            
            // Audit des modifications
            $table->foreignId('updated_by')->nullable()->constrained('users')->comment('Dernière modification par');
            $table->text('update_reason')->nullable()->comment('Raison de la modification');
            
            $table->timestamps();

            // Index pour performance
            $table->index(['category', 'sort_order'], 'settings_category_sort_idx');
            $table->index(['is_public', 'category'], 'settings_public_category_idx');
            $table->index(['is_system', 'category'], 'settings_system_category_idx');
            $table->index('key', 'settings_key_idx');
            $table->index('type', 'settings_type_idx');
        });

        // Commentaire table
        DB::statement("ALTER TABLE system_settings COMMENT = 'Paramètres système configurables de l\'application DYM'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('system_settings');
    }
};