<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hapus kolom jam_masuk_selesai
     */
    public function up(): void
    {
        Schema::table('waktus', function (Blueprint $table) {
            if (Schema::hasColumn('waktus', 'jam_masuk_selesai')) {
                $table->dropColumn('jam_masuk_selesai');
            }
        });
    }

    /**
     * Balikin lagi kalau rollback
     */
    public function down(): void
    {
        Schema::table('waktus', function (Blueprint $table) {
            if (!Schema::hasColumn('waktus', 'jam_masuk_selesai')) {
                $table->time('jam_masuk_selesai')->nullable()->after('jam_masuk_mulai');
            }
        });
    }
};
