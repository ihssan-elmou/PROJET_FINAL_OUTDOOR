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
    Schema::create('tarifs_premium', function (Blueprint $table) {
        $table->id();
        $table->foreignId('categorie_id')->constrained('categories')->cascadeOnDelete();
        $table->unsignedSmallInteger('jours');
        $table->unsignedInteger('prix');
        $table->timestamps();
        $table->unique(['categorie_id', 'jours']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tarifs_premium');
    }
};
