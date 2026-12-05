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
    $table->foreignId('objet_id')->constrained('objets')->cascadeOnDelete();

    $table->string('titre', 120);
    $table->text('description')->nullable();
    $table->decimal('prix_jour', 8, 2);
    $table->string('ville', 60)->index();
    $table->decimal('latitude', 9, 6)->nullable();
    $table->decimal('longitude', 9, 6)->nullable();

    $table->date('date_dispo');
    $table->date('date_fin_dispo')->nullable();

    $table->decimal('caution', 8, 2)->default(0);
    $table->boolean('livraison_possible')->default(false);
    $table->decimal('frais_livraison', 8, 2)->default(0);

    $table->date('premium_debut')->nullable();
    $table->date('premium_fin')->nullable();
    $table->enum('statut', ['disponible', 'en_location', 'indisponible'])->default('disponible');

    $table->index('premium_fin');
    $table->timestamps();
     });
    }

    public function down(): void
    {
        Schema::dropIfExists('annonces');
    }
};