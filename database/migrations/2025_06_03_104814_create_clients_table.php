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
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('client_code', 20)->unique()->comment('Code client unique');
            $table->string('name')->nullable()->comment('Nom de l\'entreprise');
            $table->string('company_name')->nullable()->comment('Nom de l\'entreprise');
            $table->string('contact_name')->nullable()->comment('Nom du contact principal');
            $table->string('email')->nullable()->comment('Email principal');
            $table->string('phone', 20)->nullable()->comment('Téléphone principal');
            $table->string('mobile', 20)->nullable()->comment('Mobile');
            $table->text('address')->nullable()->comment('Adresse complète');
            $table->string('city', 100)->nullable()->comment('Ville');
            $table->string('postal_code', 20)->nullable()->comment('Code postal');
            $table->string('country', 100)->default("Côte d''Ivoire")->comment('Pays');
            // $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('cascade');
            // Informations commerciales
            $table->enum('client_type', ['particulier', 'entreprise', 'administration'])->default('entreprise');
            $table->string('tax_number', 50)->nullable()->comment('Numéro de contribuable');
            $table->decimal('credit_limit', 20, 2)->default(0)->comment('Limite de crédit en FCFA');
            $table->integer('payment_days')->default(30)->comment('Délai de paiement en jours');
            $table->decimal('discount_rate', 5, 2)->default(0)->comment('Taux de remise par défaut (%)');
            
            // Préférences
            $table->boolean('active')->default(true)->comment('Client actif');
            $table->boolean('email_notifications')->default(true)->comment('Notifications email activées');
            $table->text('notes')->nullable()->comment('Notes sur le client');
            
            $table->timestamps();

            // Index pour performance
            $table->index(['active', 'company_name'], 'clients_active_name_idx');
            $table->index('client_code', 'clients_code_idx');
            $table->index('email', 'clients_email_idx');
            $table->index(['client_type', 'active'], 'clients_type_active_idx');
            $table->index('city', 'clients_city_idx');
        });

        // Commentaire table
        DB::statement("ALTER TABLE clients COMMENT = 'Table des clients DYM Manufacture'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};