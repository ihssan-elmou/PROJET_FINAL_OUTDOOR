<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('objets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proprietaire_id')->constrained('utilisateurs')->cascadeOnDelete();
            $table->foreignId('categorie_id')->constrained('categories');
            $table->string('libelle', 120);
            $table->string('marque', 60)->nullable();
            $table->string('modele', 60)->nullable();
            $table->text('description')->nullable();
            $table->string('etat', 30)->default('bon');
            $table->unsignedTinyInteger('capacite')->nullable();
            $table->enum('saison', ['toutes_saisons', 'ete', 'hiver'])->default('toutes_saisons');
            $table->decimal('poids_kg', 6, 2)->nullable();
            $table->boolean('archive')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('objets');
    }
};