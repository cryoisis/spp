<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_aktivitas_pembayarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaksi_id')->constrained('transaksi_pembayarans')->restrictOnDelete();
            $table->string('aksi');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->index(['transaksi_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_aktivitas_pembayarans');
    }
};
