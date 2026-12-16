<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scheduler_settings', function (Blueprint $table) {
            $table->time('scan_time')->default('02:00');
            $table->time('generate_time')->default('02:30');
            $table->time('refresh_time')->default('03:00');
            $table->tinyInteger('refresh_day')->default(0); // 0=Sun, 6=Sat
        });
    }

    public function down(): void
    {
        Schema::table('scheduler_settings', function (Blueprint $table) {
            $table->dropColumn(['scan_time', 'generate_time', 'refresh_time', 'refresh_day']);
        });
    }
};
