<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('absensi_media_pulang', function (Blueprint $table) {
            $table->id();

            $table->foreignId('absensi_id')
                  ->constrained('absensis')
                  ->onDelete('cascade');

            $table->enum('tipe_pulang', ['camera', 'barcode'])->default('camera');

            // Cloudinary fields
            $table->string('media_url_pulang')->nullable();
            $table->string('public_id_pulang')->nullable();

            // Ukuran file
            $table->unsignedBigInteger('file_size_pulang')->nullable();
            $table->string('file_size_readable_pulang')->nullable();

            $table->string('mime_type_pulang')->nullable();

            // Metadata tambahan (JSON)
            $table->json('metadata_pulang')->nullable();

            $table->timestamps();

            // Index
            $table->index(['absensi_id', 'tipe_pulang']);
            $table->unique('absensi_id'); // satu absensi = satu media pulang
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absensi_media_pulang');
    }
};
