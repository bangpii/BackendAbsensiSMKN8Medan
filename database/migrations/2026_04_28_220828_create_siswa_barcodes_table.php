<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('siswa_barcodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')
                  ->constrained('siswas')
                  ->onDelete('cascade');
            $table->string('barcode_value')->unique();      // isi QR: SMKN8-{siswa_id}-{random}
            $table->string('qr_image_url');                 // link Cloudinary/local
            $table->string('qr_public_id')->nullable();     // Cloudinary public_id
            $table->timestamp('generated_at');
            $table->timestamps();

            $table->unique('siswa_id');
            $table->index('barcode_value');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('siswa_barcodes');
    }
};
