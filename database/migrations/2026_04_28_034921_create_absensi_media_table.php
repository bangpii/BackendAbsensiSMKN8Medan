<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('absensi_media', function (Blueprint $table) {
            $table->id();

            $table->foreignId('absensi_id')
                  ->constrained('absensis')
                  ->onDelete('cascade');   // kalau absensi dihapus, media ikut terhapus

            $table->enum('tipe', ['camera', 'barcode'])->default('camera');

            // Cloudinary fields
            $table->string('media_url')->nullable();      // https://res.cloudinary.com/...
            $table->string('public_id')->nullable();      // cloudinary public id

            // Ukuran file
            $table->unsignedBigInteger('file_size')->nullable();           // dalam bytes
            $table->string('file_size_readable')->nullable();              // contoh: "2.4 MB"

            $table->string('mime_type')->nullable();

            // Metadata tambahan (JSON) - sangat berguna
            $table->json('metadata')->nullable();   // contoh: {"width": 1280, "height": 720, "scan_value": "SMKN8-xxx"}

            $table->timestamps();

            // Index
            $table->index(['absensi_id', 'tipe']);
            $table->unique('absensi_id');   // one-to-one (satu absensi hanya boleh punya satu media)
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('absensi_media');
    }
};
