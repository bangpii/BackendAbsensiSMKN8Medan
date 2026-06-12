<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {

            // 🔥 STATUS ONLINE
            $table->boolean('is_online')->default(false)->after('photo');

            // 🔥 LAST SEEN (KAYAK WA)
            $table->timestamp('last_seen')->nullable()->after('is_online');

        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {

            $table->dropColumn('is_online');
            $table->dropColumn('last_seen');

        });
    }
};
