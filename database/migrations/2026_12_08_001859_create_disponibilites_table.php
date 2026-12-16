<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disponibilites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('annonce_id')->constrained('annonces')->cascadeOnDelete();
            $table->unsignedTinyInteger('jour_semaine');      // 1 = lundi ... 7 = dimanche (ISO)
            $table->time('heure_debut')->default('00:00:00');
            $table->time('heure_fin')->default('23:59:59');
            $table->timestamps();

            $table->index(['annonce_id', 'jour_semaine']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disponibilites');
    }
};