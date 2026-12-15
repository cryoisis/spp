<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_santri', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('santri_id')->constrained()->cascadeOnDelete();
            $table->string('jenis_hubungan')->default('wali');
            $table->timestamps();

            $table->unique(['user_id', 'santri_id']);
            $table->index('santri_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_santri');
    }
};
