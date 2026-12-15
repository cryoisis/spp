<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi_pembayarans', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_transaksi')->unique();
            $table->foreignId('santri_id')->constrained()->restrictOnDelete();
            $table->date('tanggal_pembayaran');
            $table->string('metode');
            $table->unsignedBigInteger('total');
            $table->foreignId('dicatat_oleh')->constrained('users')->restrictOnDelete();
            $table->string('status')->default('aktif');
            $table->dateTime('dicatat_pada');
            $table->foreignId('dibatalkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('dibatalkan_pada')->nullable();
            $table->text('alasan_pembatalan')->nullable();
            $table->timestamps();

            $table->index(['status', 'tanggal_pembayaran']);
            $table->index(['santri_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_pembayarans');
    }
};
