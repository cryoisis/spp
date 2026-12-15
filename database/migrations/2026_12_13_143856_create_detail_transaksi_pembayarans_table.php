<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_transaksi_pembayarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaksi_id')->constrained('transaksi_pembayarans')->restrictOnDelete();
            $table->foreignId('tagihan_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('nominal');
            $table->timestamps();

            $table->index('tagihan_id');
            $table->index('transaksi_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_transaksi_pembayarans');
    }
};
