<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('waktus', function (Blueprint $table) {
            $table->id();

            // Nama aturan (optional, biar fleksibel)
            $table->string('nama')->nullable();

            // JAM MASUK
            $table->time('jam_masuk_mulai');     // contoh: 06:00
            $table->time('jam_masuk_selesai');   // contoh: 11:59

            // JAM PULANG
            $table->time('jam_pulang_mulai');    // contoh: 15:00

            // BATAS TERLAMBAT
            $table->time('batas_terlambat');     // contoh: 07:00

            // STATUS AKTIF
            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('waktus');
    }
};
