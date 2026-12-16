<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Platform credentials
        Schema::create('platform_credentials', function (Blueprint $table) {
            $table->id();
            $table->string('platform'); // twitter, facebook, instagram, youtube, tiktok
            $table->string('key');      // oauth_token, api_key, page_id, etc.
            $table->text('value')->nullable();
            $table->timestamps();
            $table->unique(['platform', 'key']);
        });

        // Social post publish logs
        Schema::create('social_post_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('social_post_id');
            $table->string('status'); // queued, publishing, published, failed
            $table->text('message')->nullable();
            $table->timestamps();
            $table->index('social_post_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_post_logs');
        Schema::dropIfExists('platform_credentials');
    }
};
