<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contestations_avis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evaluation_id')->constrained('evaluations')->cascadeOnDelete();
            $table->foreignId('auteur_id')->constrained('utilisateurs');   // la personne évaluée qui conteste
            $table->enum('motif', ['reponses_inexactes', 'represailles', 'autre_reservation', 'autre']);
            $table->text('details')->nullable();                           // précision courte (obligatoire si « autre »)
            $table->enum('statut', ['ouverte', 'acceptee', 'refusee'])->default('ouverte');
            $table->text('reponse_admin')->nullable();
            $table->dateTime('traitee_le')->nullable();
            $table->unique(['evaluation_id', 'auteur_id']);                // une seule contestation par personne et par avis
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contestations_avis');
    }
};