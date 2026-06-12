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
        Schema::create('lokasis', function (Blueprint $table) {

            $table->id();

            $table->string('nama_lokasi')
                ->default('SMKN 8 Medan');

            $table->decimal('lat_min', 10, 7);
            $table->decimal('lat_max', 10, 7);

            $table->decimal('lng_min', 10, 7);
            $table->decimal('lng_max', 10, 7);

            $table->boolean('is_active')
                ->default(true);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lokasis');
    }
};
