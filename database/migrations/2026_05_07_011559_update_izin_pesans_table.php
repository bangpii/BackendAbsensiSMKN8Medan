<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * RUN MIGRATION
     */
    public function up(): void
    {
        Schema::table('izin_pesans', function (Blueprint $table) {

            // 🔥 TAMBAHAN FIELD BARU
            $table->unsignedBigInteger('sender_id')->after('izin_id');
            $table->enum('sender_type', ['siswa', 'admin'])->after('sender_id');

            $table->boolean('is_read')->default(false)->after('pesan');
            $table->timestamp('read_at')->nullable()->after('is_read');

            // 🔥 INDEX (biar cepat query)
            $table->index('sender_id');
            $table->index('is_read');
        });
    }

    /**
     * ROLLBACK
     */
    public function down(): void
    {
        Schema::table('izin_pesans', function (Blueprint $table) {

            $table->dropColumn([
                'sender_id',
                'sender_type',
                'is_read',
                'read_at'
            ]);
        });
    }
};
