<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_perubahan_tarifs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tarif_spp_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('nominal_lama');
            $table->unsignedBigInteger('nominal_baru');
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamps();

            $table->index(['tarif_spp_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_perubahan_tarifs');
    }
};
