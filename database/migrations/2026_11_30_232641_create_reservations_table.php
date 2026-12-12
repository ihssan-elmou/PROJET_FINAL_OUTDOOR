<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('utilisateurs');
            $table->foreignId('annonce_id')->constrained('annonces');
            $table->date('date_debut');
            $table->date('date_fin');                                 // >= date_debut (R5)
            $table->enum('statut', ['en_attente', 'confirmee', 'refusee', 'expiree', 'annulee', 'terminee'])
                  ->default('en_attente');
            $table->enum('mode_recuperation', ['retrait', 'livraison'])->default('retrait');
            $table->string('adresse_livraison', 255)->nullable();
            $table->decimal('frais_livraison', 10, 2)->default(0);
            $table->decimal('prix_total', 10, 2);
            $table->dateTime('date_expiration')->nullable();          // 48 h (R15)

            $table->string('annulee_par', 20)->nullable();            // client | partenaire | systeme (R26)
            $table->boolean('tardive')->default(false);               // R24
            $table->dateTime('date_annulation')->nullable();
            $table->boolean('etait_confirmee')->default(false);       // compteur d'annulations 
            $table->index(['annonce_id', 'date_debut', 'date_fin']);  // chevauchements (R6)
            $table->timestamps();
                 
            // Caution
            $table->decimal('caution_montant', 8, 2)->default(0);
            $table->enum('caution_statut', ['non_debitee', 'en_litige', 'liberee', 'retenue'])->default('non_debitee');
            $table->decimal('caution_montant_demande', 8, 2)->nullable();
            $table->text('caution_motif')->nullable();
             $table->dateTime('caution_demandee_le')->nullable();
            $table->decimal('caution_montant_retenu', 8, 2)->nullable();
            $table->text('caution_decision_motif')->nullable();
            $table->dateTime('caution_traitee_le')->nullable();
            $table->index('caution_statut');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};