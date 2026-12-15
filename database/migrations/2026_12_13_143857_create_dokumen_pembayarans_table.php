<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumen_pembayarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaksi_id')->constrained('transaksi_pembayarans')->restrictOnDelete();
            $table->string('jenis');
            $table->string('path');
            $table->string('nama_asli');
            $table->string('mime_type');
            $table->unsignedBigInteger('ukuran');
            $table->foreignId('diunggah_oleh')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('versi')->default(1);
            $table->timestamps();

            $table->index(['transaksi_id', 'jenis', 'versi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_pembayarans');
    }
};
