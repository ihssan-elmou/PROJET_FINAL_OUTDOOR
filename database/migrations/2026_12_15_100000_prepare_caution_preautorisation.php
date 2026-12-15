<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;


return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paiements', function (Blueprint $table) {
            $table->string('type', 20)->change();
            $table->string('statut', 30)->default('en_attente')->change();
        });

        Schema::table('paiements', function (Blueprint $table) {
            $table->dateTime('autorisation_expire_le')->nullable()->after('date_paiement');
            $table->decimal('montant_capture', 10, 2)->default(0)->after('montant_rembourse');
        });
    }

    public function down(): void
    {
        Schema::table('paiements', function (Blueprint $table) {
            $table->dropColumn(['autorisation_expire_le', 'montant_capture']);
        });

        // On ne peut revenir à l'enum qu'une fois les lignes de caution supprimées.
        DB::table('paiements')->where('type', 'caution')->delete();

        Schema::table('paiements', function (Blueprint $table) {
            $table->enum('type', ['location', 'premium'])->change();
            $table->enum('statut', ['en_attente', 'paye', 'echoue', 'rembourse', 'rembourse_partiel'])
                  ->default('en_attente')->change();
        });
    }
};