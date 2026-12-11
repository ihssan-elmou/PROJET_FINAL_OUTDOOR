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
    Schema::table('paiements', function (Blueprint $table) {
        $table->string('transaction_id')->nullable()->after('reference');
        $table->index('transaction_id');
    });
}

public function down(): void
{
    Schema::table('paiements', function (Blueprint $table) {
        $table->dropIndex(['transaction_id']);
        $table->dropColumn('transaction_id');
    });
}
};
