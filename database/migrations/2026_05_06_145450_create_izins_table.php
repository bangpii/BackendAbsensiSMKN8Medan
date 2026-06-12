<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('izins', function (Blueprint $table) {
            $table->id();

            // relasi
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('siswa_id')->nullable()->constrained()->nullOnDelete();

            // snapshot data (biar aman walau LMS berubah)
            $table->string('nama_lengkap');
            $table->string('nisn')->nullable();
            $table->string('kelas')->nullable();
            $table->string('jurusan')->nullable();

            // data izin
            $table->date('tanggal_izin');
            $table->enum('jenis_izin', ['sakit', 'izin', 'lainnya']);
            $table->text('keterangan')->nullable();

            // status dari admin
            $table->enum('status', ['pending', 'disetujui', 'ditolak'])->default('pending');

            // siapa yang approve
            $table->foreignId('disetujui_oleh')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('disetujui_pada')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('izins');
    }
};
