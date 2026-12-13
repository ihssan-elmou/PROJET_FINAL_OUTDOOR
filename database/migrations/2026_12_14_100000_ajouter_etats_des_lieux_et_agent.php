<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('etats_des_lieux', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained('reservations')->cascadeOnDelete();
            $table->enum('moment', ['depart', 'retour']);
            $table->foreignId('auteur_id')->constrained('utilisateurs');
            $table->boolean('endommage')->default(false);
            $table->boolean('manquant')->default(false);
            $table->boolean('non_conforme')->default(false);
            $table->text('commentaire')->nullable();
            $table->json('photos')->nullable();
            $table->enum('reponse', ['valide', 'desaccord'])->nullable(); // réponse de l'autre partie
            $table->dateTime('repondu_le')->nullable();
            $table->timestamps();
            $table->unique(['reservation_id', 'moment']);
        });

        Schema::table('reclamations', function (Blueprint $table) {
            $table->decimal('montant_demande', 10, 2)->default(0);
            $table->decimal('montant_accorde', 10, 2)->nullable();
            $table->enum('reponse', ['acceptee', 'contestee'])->nullable();
            $table->text('reponse_texte')->nullable();
            $table->dateTime('date_limite_reponse')->nullable();
        });

        Schema::table('photos_reclamation', function (Blueprint $table) {
            $table->foreignId('auteur_id')->nullable()->constrained('utilisateurs');
        });
    }

    public function down(): void
    {
        Schema::table('photos_reclamation', fn (Blueprint $t) => $t->dropConstrainedForeignId('auteur_id'));
        Schema::table('reclamations', fn (Blueprint $t) => $t->dropColumn(
            ['montant_demande', 'montant_accorde', 'reponse', 'reponse_texte', 'date_limite_reponse']
        ));
        Schema::dropIfExists('etats_des_lieux');
    }
};
