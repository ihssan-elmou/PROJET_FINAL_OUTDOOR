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
    Schema::create('reservations', function (Blueprint $table) {
        $table->id();
        $table->foreignId('client_id')->constrained('utilisateurs');
        $table->foreignId('annonce_id')->constrained('annonces');
        $table->date('date_debut');
        $table->date('date_fin');                                 // >= date_debut (R5), validé dans le code
        $table->enum('statut', ['en_attente', 'confirmee', 'refusee', 'expiree', 'annulee', 'terminee'])
              ->default('en_attente');
        $table->enum('mode_recuperation', ['retrait', 'livraison'])->default('retrait');
        $table->string('adresse_livraison', 255)->nullable();     // obligatoire si livraison
        $table->decimal('frais_livraison', 10, 2)->default(0);
        $table->decimal('prix_total', 10, 2);
        $table->dateTime('date_expiration')->nullable();          // 48 h (R15)

        $table->index(['annonce_id', 'date_debut', 'date_fin']);  // contrôle des chevauchements (R6)
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('reservations');
}
};
