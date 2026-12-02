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
    Schema::create('photos_reclamation', function (Blueprint $table) {
        $table->id();
        $table->foreignId('reclamation_id')->constrained('reclamations')->cascadeOnDelete();
        $table->string('chemin', 255);
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('photos_reclamation');
}
};
