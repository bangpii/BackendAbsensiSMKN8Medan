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
        Schema::table('waktus', function (Blueprint $table) {

            $table->time('batas_terlambat_pulang')
                ->nullable()
                ->after('jam_pulang_mulai');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('waktus', function (Blueprint $table) {

            $table->dropColumn('batas_terlambat_pulang');

        });
    }
};
