<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tagihans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('santri_id')->constrained()->restrictOnDelete();
            $table->string('tahun_ajaran');
            $table->string('semester');
            $table->unsignedTinyInteger('bulan');
            $table->unsignedSmallInteger('tahun');
            $table->unsignedBigInteger('nominal');
            $table->date('jatuh_tempo');
            $table->timestamps();

            $table->unique(['santri_id', 'bulan', 'tahun']);
            $table->index(['tahun_ajaran', 'semester']);
            $table->index('jatuh_tempo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tagihans');
    }
};
