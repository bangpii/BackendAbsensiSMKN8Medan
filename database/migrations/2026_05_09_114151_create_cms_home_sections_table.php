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
        Schema::create('cms_home_sections', function (Blueprint $table) {

            $table->id();

            // type content
            $table->enum('section_type', [
                'event',
                'pengumuman',
            ]);

            // id dari tabel terkait
            $table->unsignedBigInteger('ref_id');

            // aktif tampil di home
            $table->boolean('is_active')->default(true);

            // urutan tampil
            $table->integer('urutan')->default(0);

            $table->timestamps();

            // index biar cepat
            $table->index(['section_type', 'ref_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cms_home_sections');
    }
};
