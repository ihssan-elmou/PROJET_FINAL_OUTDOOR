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
    Schema::create('abonnements', function (Blueprint $table) {
        $table->id();
        $table->foreignId('client_id')->constrained('utilisateurs')->cascadeOnDelete();
        $table->string('ville', 60)->nullable();
        $table->foreignId('categorie_id')->nullable()->constrained('categories')->nullOnDelete();
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('abonnements');
}
};
