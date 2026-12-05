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
    Schema::create('codes_2fa', function (Blueprint $table) {
        $table->id();
        $table->foreignId('utilisateur_id')->constrained('utilisateurs')->cascadeOnDelete();
        $table->string('code_hash', 255);
        $table->dateTime('expire_le');
        $table->enum('type', ['inscription', 'connexion', 'partenaire'])->default('inscription');
        $table->boolean('utilise')->default(false);
        $table->unsignedTinyInteger('tentatives')->default(0);   // 5 maximum
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('codes_2fa');
}
};
