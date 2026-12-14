<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Durée choisie pour un paiement premium (7, 15 ou 30 jours) : nécessaire pour activer après le paiement en ligne. */
    public function up(): void
    {
        Schema::table('paiements', function (Blueprint $table) {
            $table->unsignedSmallInteger('duree_jours')->nullable()->after('montant');
        });
    }

    public function down(): void
    {
        Schema::table('paiements', function (Blueprint $table) {
            $table->dropColumn('duree_jours');
        });
    }
};