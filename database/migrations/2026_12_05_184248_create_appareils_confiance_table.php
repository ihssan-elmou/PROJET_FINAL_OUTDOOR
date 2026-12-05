<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appareils_confiance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('utilisateur_id')->constrained('utilisateurs')->cascadeOnDelete();
            $table->string('token_hash', 255)->index();   // hash du jeton, jamais le jeton en clair
            $table->dateTime('expire_le');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appareils_confiance');
    }
};