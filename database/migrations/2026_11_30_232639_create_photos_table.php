<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('objet_id')->constrained('objets')->cascadeOnDelete();
            $table->string('chemin', 255);
            $table->boolean('est_principale')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('photos');
    }
};