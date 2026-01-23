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
        Schema::table('orders', function (Blueprint $table) {
            $table->string('checkout_url')->nullable(); // Untuk menyimpan URL checkout Xendit
            //$table->string('payment_number')->nullable(); // Untuk No VA atau instruksi
            //$table->string('payment_channel')->nullable(); // Untuk nama Bank/E-wallet
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            //
        });
    }
};
