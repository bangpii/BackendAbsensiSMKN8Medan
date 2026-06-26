<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('liburs', function (Blueprint $table) {

            $table->date('tanggal_mulai')
                  ->nullable()
                  ->after('tanggal');

            $table->date('tanggal_selesai')
                  ->nullable()
                  ->after('tanggal_mulai');
        });

        // copy data lama
        DB::statement("
            UPDATE liburs
            SET
                tanggal_mulai = tanggal,
                tanggal_selesai = tanggal
        ");
    }

    public function down(): void
    {
        Schema::table('liburs', function (Blueprint $table) {

            $table->dropColumn([
                'tanggal_mulai',
                'tanggal_selesai'
            ]);
        });
    }
};
