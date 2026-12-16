<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Video job queue — tracks video generation and rendering
        Schema::create('video_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('platform'); // youtube, instagram, tiktok, facebook
            $table->json('script')->nullable();
            $table->string('status')->default('pending'); // pending, scripting, assembling, rendering, ready, failed
            $table->string('output_path')->nullable();
            $table->string('resolution')->nullable(); // 1920x1080, 1080x1920, etc.
            $table->float('duration')->nullable(); // in seconds
            $table->string('thumbnail_path')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        // Social media posts — scheduled and published content
        Schema::create('social_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('platform'); // youtube, instagram, facebook, tiktok
            $table->string('content_type')->default('video'); // video, image, text
            $table->json('content')->nullable(); // {title, description, hashtags, captions}
            $table->string('status')->default('draft'); // draft, scheduled, published, failed
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->string('platform_post_id')->nullable();
            $table->string('platform_url')->nullable();
            $table->json('engagement')->nullable(); // {views, likes, shares, comments}
            $table->text('error_message')->nullable();
            $table->timestamps();
        });

        // Automation rules — configurable triggers for the content factory
        Schema::create('automation_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('trigger_event'); // product.created, product.content_generated, schedule.daily, schedule.weekly
            $table->json('conditions')->nullable(); // {type: camera, min_rating: 4, etc}
            $table->json('actions')->nullable(); // {generate_images: true, platforms: [youtube, instagram], publish: true}
            $table->boolean('enabled')->default(true);
            $table->timestamp('last_triggered_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('automation_rules');
        Schema::dropIfExists('social_posts');
        Schema::dropIfExists('video_jobs');
    }
};
