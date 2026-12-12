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
    Schema::create('reclamations', function (Blueprint $table) {
        $table->id();
        $table->foreignId('reservation_id')->constrained('reservations')->cascadeOnDelete();
        $table->foreignId('auteur_id')->constrained('utilisateurs');
        $table->enum('motif', ['materiel_endommage', 'materiel_manquant', 'non_conforme', 'autre']);
        $table->text('description');
        $table->enum('statut', ['ouverte', 'en_cours', 'cloturee'])->default('ouverte');
        $table->dateTime('date_creation')->useCurrent();
        $table->text('reponse_admin')->nullable();      
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('reclamations');
}
};
