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
        Schema::create('absensis', function (Blueprint $table) {
            $table->id();

            // 🔥 RELASI
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('siswa_id')->nullable()->constrained()->nullOnDelete();

            // 🔥 DATA ABSENSI
            $table->date('tanggal');

            $table->time('jam_masuk')->nullable();
            $table->time('jam_pulang')->nullable();

            // 🔥 STATUS
            $table->enum('status', ['hadir', 'terlambat', 'izin', 'alpa'])
                  ->default('hadir');

            // 🔥 LOKASI (GPS)
            $table->decimal('lat_masuk', 10, 7)->nullable();
            $table->decimal('lng_masuk', 10, 7)->nullable();

            $table->decimal('lat_pulang', 10, 7)->nullable();
            $table->decimal('lng_pulang', 10, 7)->nullable();

            // 🔥 INFO TAMBAHAN
            $table->string('keterangan')->nullable(); // alasan izin dll

            $table->timestamps();

            // 🔥 UNIQUE (1 hari 1 absensi)
            $table->unique(['user_id', 'tanggal']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('absensis');
    }
};
