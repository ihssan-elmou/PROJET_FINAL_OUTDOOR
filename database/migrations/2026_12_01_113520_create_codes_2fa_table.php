<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('codes_2fa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('utilisateur_id')->constrained('utilisateurs')->cascadeOnDelete();
            $table->string('code');
            $table->timestamp('expire_a');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('codes_2fa');
    }
};