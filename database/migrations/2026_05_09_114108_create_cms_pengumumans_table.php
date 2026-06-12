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
        Schema::create('cms_pengumumans', function (Blueprint $table) {

            $table->id();

            // admin creator
            $table->foreignId('admin_id')
                ->nullable()
                ->constrained('admins')
                ->nullOnDelete();

            // konten
            $table->string('judul');
            $table->text('isi');

            // icon feather / boxicons
            $table->enum('icon', [

                // feather
                'fileText',
                'clipboard',
                'alertCircle',
                'star',
                'calendar',
                'bell',
                'book',
                'award',
                'checkCircle',
                'info',

                // boxicons
                'bx_wallet',
                'bx_calendar_event',
                'bx_news',
                'bx_book',
                'bx_bell',

            ])->default('info');

            // warna icon
            $table->string('warna')->default('#2563EB');

            // publish
            $table->boolean('is_active')->default(true);

            // pin ke atas
            $table->boolean('is_pinned')->default(false);

            // urutan
            $table->integer('urutan')->default(0);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cms_pengumumans');
    }
};
