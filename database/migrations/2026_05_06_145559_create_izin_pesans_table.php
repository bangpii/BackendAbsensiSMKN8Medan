<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('izin_pesans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('izin_id')->constrained()->cascadeOnDelete();

            // siapa yang kirim
            $table->enum('pengirim', ['siswa', 'admin']);

            $table->text('pesan');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('izin_pesans');
    }
};
