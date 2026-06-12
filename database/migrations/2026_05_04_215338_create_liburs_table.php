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
        Schema::create('liburs', function (Blueprint $table) {
            $table->id();

            // tanggal libur (UNIQUE biar tidak dobel)
            $table->date('tanggal')->unique();

            // nama libur (Hari Buruh, Kemerdekaan, dll)
            $table->string('nama')->nullable();

            // deskripsi tambahan
            $table->string('keterangan')->nullable();

            // tipe libur (optional tapi future proof)
            $table->enum('tipe', ['nasional', 'sekolah', 'custom'])
                  ->default('nasional');

            // aktif / tidak
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            // 🔥 index biar cepat query
            $table->index('tanggal');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('liburs');
    }
};
