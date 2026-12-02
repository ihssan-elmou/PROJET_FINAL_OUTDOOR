<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('annonces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partenaire_id')->constrained('utilisateurs')->cascadeOnDelete();
            $table->foreignId('categorie_id')->constrained('categories');

            $table->string('titre', 120);
            $table->text('description')->nullable();
            $table->decimal('prix_jour', 8, 2);                 // > 0 : validé dans StoreAnnonceRequest
            $table->string('ville', 60)->index();
            $table->decimal('latitude', 9, 6)->nullable();      // carte Leaflet
            $table->decimal('longitude', 9, 6)->nullable();

            $table->date('date_dispo');
            $table->date('date_fin_dispo')->nullable();

            $table->unsignedTinyInteger('capacite')->nullable();
            $table->enum('saison', ['toutes_saisons', 'ete', 'hiver'])->default('toutes_saisons');
            $table->decimal('poids_kg', 6, 2)->nullable();
            $table->decimal('caution', 8, 2)->default(0);

            $table->boolean('livraison_possible')->default(false);
            $table->decimal('frais_livraison', 8, 2)->default(0);

            $table->date('premium_debut')->nullable();          // R7
            $table->date('premium_fin')->nullable();
            $table->boolean('archivee')->default(false);

            $table->index('premium_fin');                       // page d'accueil
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('annonces');
    }
};