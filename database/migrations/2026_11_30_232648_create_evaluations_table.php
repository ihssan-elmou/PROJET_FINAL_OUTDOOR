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
    Schema::create('evaluations', function (Blueprint $table) {
        $table->id();
        $table->foreignId('reservation_id')->constrained('reservations')->cascadeOnDelete();
        $table->foreignId('auteur_id')->constrained('utilisateurs');
        $table->enum('cible', ['objet', 'partenaire', 'client']);
        $table->unsignedTinyInteger('note');                      // 1 à 5, validé dans le code
        $table->text('commentaire')->nullable();
        $table->boolean('visible')->default(false);               // R9, R10
        $table->dateTime('date_reponse')->nullable();

        $table->unique(['reservation_id', 'auteur_id', 'cible']); // R16
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('evaluations');
}
};
