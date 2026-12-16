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
    Schema::create('paiements', function (Blueprint $table) {
        $table->id();
        $table->foreignId('reservation_id')->nullable()->constrained('reservations')->nullOnDelete();
        $table->foreignId('annonce_id')->nullable()->constrained('annonces')->nullOnDelete();
        $table->enum('type', ['location', 'premium']);
        $table->decimal('montant', 10, 2);
        $table->decimal('montant_rembourse', 10, 2)->default(0);
        $table->enum('statut', ['en_attente', 'paye', 'echoue', 'rembourse', 'rembourse_partiel'])->default('en_attente');
        $table->string('reference', 50)->unique();
        $table->dateTime('date_paiement')->nullable();
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('paiements');
}
};
