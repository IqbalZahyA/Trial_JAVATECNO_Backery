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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cake_id')->constrained()->onDelete('cascade'); // Terhubung ke tabel cakes
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Siapa yang beli?
            $table->integer('quantity');
            $table->integer('total_price');
            $table->string('status')->default('pending'); // pending, success, cancelled
            $table->timestamps(); // Ini otomatis mencatat KAPAN pembelian terjadi
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
