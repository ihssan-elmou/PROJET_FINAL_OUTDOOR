<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ajouter les réponses du questionnaire.
     */
    public function up(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            $table->json('reponses')->nullable();
        });
    }

    /**
     * Supprimer la colonne en cas de rollback.
     */
    public function down(): void
    {
        Schema::table('evaluations', function (Blueprint $table) {
            $table->dropColumn('reponses');
        });
    }
};