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
            $table->foreignId('client_id')->constrained('utilisateurs')->cascadeOnDelete();
            $table->foreignId('annonce_id')->constrained('annonces')->cascadeOnDelete();
            $table->date('date_debut');
            $table->date('date_fin');                       // >= date_debut (R5)
            $table->enum('statut', ['en_attente', 'confirmee', 'refusee', 'expiree', 'annulee', 'terminee'])
                  ->default('en_attente');
            $table->enum('mode_recuperation', ['retrait', 'livraison'])->default('retrait');
            $table->string('adresse_livraison')->nullable();
            $table->decimal('frais_livraison', 10, 2)->default(0);
            $table->decimal('prix_total', 10, 2);
            $table->dateTime('date_expiration')->nullable(); // 48 h après la demande (R15)
            $table->timestamps();

            $table->index(['annonce_id', 'date_debut', 'date_fin']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};