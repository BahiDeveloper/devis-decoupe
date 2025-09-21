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
    public function up()
    {
        Schema::create('company_info', function (Blueprint $table) {
            $table->id();
            $table->string('name')->default('DYM Manufacture');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('phone_1')->nullable();
            $table->text('address')->nullable();
            $table->string('postal_code')->nullable();
            $table->string('city')->nullable();
            $table->string('country')->default("Côte d\'Ivoire");
            $table->string('website')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('siret')->nullable();
            $table->string('tva_rate')->nullable();
            $table->string('quote_number_prefix')->nullable()->default('DV'); 
            $table->integer('quote_validity_days')->default(30); 
            $table->string('slogan')->nullable()->default('Spécialiste de la découpe laser de précision');
            $table->string('mot_remerciement')->nullable()->default("Merci pour votre confiance ! Notre équipe reste à votre disposition.");
            $table->text('notes_laser')->nullable()->default("Le temps laser affiché est estimatif et peut impacter le montant final selon la complexité des découpes. Les temps << en attente >> seront confirmés après analyse des fichiers DXF. Un supplément pourra être appliqué.");         
            $table->integer('laser_cost_per_second')->default(10); // Correction ici

            $table->timestamps();
        });

        // Insérer les données par défaut
        DB::table('company_info')->insert([
            'name' => 'DYM Manufacture',
            'email' => null,
            'phone' => null,
            'phone_1' => null,
            'address' => 'Cocody Angré Nouveau CHU',
            'postal_code' => null,
            'city' => 'Abidjan',
            'country' => "Côte d\'Ivoire",
            'website' => null,
            'logo_path' => null,
            'siret' => null,
            'tva_rate' => '18',
            'quote_validity_days' => 30,
            'laser_cost_per_second' => 10.00,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down()
    {
        Schema::dropIfExists('company_info');
    }
};
