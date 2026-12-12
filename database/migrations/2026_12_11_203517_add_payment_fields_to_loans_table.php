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

        Schema::table('loans', function (Blueprint $table) {
            $table->string('payment_method', 20)->default('cash');
            $table->string('payment_status', 20)->default('unpaid');
            $table->string('status', 20)->default('preparing')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loans', function (Blueprint $table) {
            $table->dropColumn(['payment_method', 'payment_status',]);
            $table->string('status', 20)->default('pending')->change();
        });
    }
};
