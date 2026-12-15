<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suivis_partenaires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('utilisateurs')->cascadeOnDelete();
            $table->foreignId('partenaire_id')->constrained('utilisateurs')->cascadeOnDelete();
            $table->unique(['client_id', 'partenaire_id']);   // un seul suivi par client et par partenaire
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suivis_partenaires');
    }
};