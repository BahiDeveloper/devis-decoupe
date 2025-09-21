<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   /**
    * Créer la table des notifications temps réel pour DYM
    * Système SSE avec notifications sonores pour workflow devis
    */
   public function up(): void
   {
       Schema::create('notifications', function (Blueprint $table) {
           // Identifiant unique de la notification
           $table->id();
           
           // Type de notification (new_quote, status_changed, validation_required, etc.)
           $table->string('type', 50)->comment('Type de notification (new_quote, status_changed, etc.)');
           
           // Utilisateur destinataire de la notification
           $table->string('notifiable_type')->default('App\\Models\\User')->comment('Type du modèle destinataire');
           $table->unsignedBigInteger('notifiable_id')->comment('ID de l\'utilisateur destinataire');
           
           // Données de la notification au format JSON
           $table->json('data')->comment('Données contextuelles (quote_id, client_name, amount, etc.)');
           
           // URL d'action directe depuis la notification
           $table->string('action_url', 500)->nullable()->comment('Lien vers l\'action à effectuer');
           
           // États de la notification
           $table->timestamp('read_at')->nullable()->comment('Date/heure de lecture par l\'utilisateur');
           $table->timestamp('acknowledged_at')->nullable()->comment('Date/heure de prise d\'action');
           
           // Niveau d'urgence (normal, urgent, critical)
           $table->enum('urgency', ['normal', 'urgent', 'critical'])->default('normal')->comment('Niveau d\'urgence pour affichage');
           
           // Expiration automatique de la notification
           $table->timestamp('expires_at')->nullable()->comment('Date d\'expiration de la notification');
           
           // Métadonnées
           $table->timestamps();
           
           // Index pour optimiser les requêtes fréquentes
           $table->index(['notifiable_type', 'notifiable_id'], 'idx_notifiable');
           $table->index(['notifiable_id', 'read_at'], 'idx_unread');
           $table->index(['type', 'created_at'], 'idx_type_created');
           $table->index(['urgency', 'read_at'], 'idx_urgency_unread');
           
           // Contrainte de clé étrangère vers users
           $table->foreign('notifiable_id')->references('id')->on('users')->onDelete('cascade');
       });
   }

   /**
    * Supprimer la table des notifications
    */
   public function down(): void
   {
       Schema::dropIfExists('notifications');
   }
};