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
        Schema::create('cms_events', function (Blueprint $table) {

            $table->id();

            // admin creator
            $table->foreignId('admin_id')
                ->nullable()
                ->constrained('admins')
                ->nullOnDelete();

            // konten
            $table->string('judul');
            $table->text('deskripsi')->nullable();

            // kategori
            $table->string('kategori')->nullable();

            // warna UI flutter
            $table->string('warna')->default('#2563EB');

            // gambar cloudinary
            $table->text('gambar_url');

            // tanggal event
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();

            // publish
            $table->boolean('is_active')->default(true);

            // urutan carousel
            $table->integer('urutan')->default(0);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cms_events');
    }
};
