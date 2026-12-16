<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scheduler_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('scan_enabled')->default(false);
            $table->boolean('generate_enabled')->default(false);
            $table->boolean('refresh_enabled')->default(false);
            $table->integer('batch_cap')->default(10);
            $table->json('post_types')->default('["camera","lens","accessory"]');
            $table->integer('refresh_months')->default(6);
            $table->timestamp('last_scan')->nullable();
            $table->timestamp('last_generate')->nullable();
            $table->timestamp('last_refresh')->nullable();
            $table->timestamps();
        });

        Schema::create('automation_run_logs', function (Blueprint $table) {
            $table->id();
            $table->string('job'); // scan, generate, refresh
            $table->text('message')->nullable();
            $table->integer('processed')->default(0);
            $table->integer('skipped')->default(0);
            $table->json('details')->nullable();
            $table->string('status')->default('success'); // success, failed, partial
            $table->integer('duration_ms')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('automation_run_logs');
        Schema::dropIfExists('scheduler_settings');
    }
};
