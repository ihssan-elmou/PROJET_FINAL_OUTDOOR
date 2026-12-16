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
    Schema::create('taches_agent', function (Blueprint $table) {
        $table->id();
        $table->enum('type', ['expiration', 'rappel_debut', 'rappel_fin', 'relance', 'publication', 'fin_premium']);
        $table->foreignId('reservation_id')->nullable()->constrained('reservations')->cascadeOnDelete();
        $table->foreignId('annonce_id')->nullable()->constrained('annonces')->cascadeOnDelete();
        $table->foreignId('destinataire_id')->nullable()->constrained('utilisateurs')->nullOnDelete();
        $table->dateTime('date_prevue')->index();
        $table->enum('statut', ['en_attente', 'executee', 'annulee', 'echec'])->default('en_attente');
        $table->unsignedTinyInteger('nb_tentatives')->default(0);
        $table->dateTime('date_execution')->nullable();
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('taches_agent');
}
};
