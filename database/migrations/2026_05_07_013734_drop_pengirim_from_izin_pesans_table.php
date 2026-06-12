<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * JALANKAN MIGRATION
     */
    public function up(): void
    {
        Schema::table('izin_pesans', function (Blueprint $table) {
            // 🔥 HAPUS FIELD PENGIRIM
            $table->dropColumn('pengirim');
        });
    }

    /**
     * ROLLBACK (kalau dibalik)
     */
    public function down(): void
    {
        Schema::table('izin_pesans', function (Blueprint $table) {
            // 🔥 BALIKIN LAGI (kalau rollback)
            $table->enum('pengirim', ['siswa', 'admin'])->after('izin_id');
        });
    }
};
