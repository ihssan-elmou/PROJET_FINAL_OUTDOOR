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
    Schema::create('messages', function (Blueprint $table) {
        $table->id();
        $table->foreignId('annonce_id')->constrained('annonces')->cascadeOnDelete();
        $table->foreignId('client_id')->constrained('utilisateurs')->cascadeOnDelete();
        $table->foreignId('expediteur_id')->constrained('utilisateurs')->cascadeOnDelete();
        $table->text('contenu');
        $table->dateTime('date_envoi')->useCurrent();
        $table->boolean('lu')->default(false);

        $table->index(['annonce_id', 'client_id']);               // une conversation
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('messages');
}
};
