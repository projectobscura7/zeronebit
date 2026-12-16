<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_generation_logs', function (Blueprint $table) {
            $table->id();
            $table->string('type');                 // camera_review, lens_review, seo_meta, content_refresh, etc.
            $table->nullableMorphs('target');       // product_id, page_id, etc.
            $table->string('model');                // deepseek-chat, deepseek-reasoner
            $table->unsignedInteger('prompt_tokens')->default(0);
            $table->unsignedInteger('completion_tokens')->default(0);
            $table->unsignedInteger('total_tokens')->default(0);
            $table->decimal('estimated_cost', 10, 6)->default(0);
            $table->string('status')->default('success'); // success, failed, partial
            $table->json('request_meta')->nullable();    // prompt version, options used
            $table->text('error_message')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamps();

            $table->index('type');
            $table->index('status');
            $table->index('created_at');
        });

        // Add AI columns to products
        Schema::table('products', function (Blueprint $table) {
            $table->timestamp('ai_generated_at')->nullable()->after('wp_modified_at');
            $table->unsignedTinyInteger('ai_score')->nullable()->after('ai_generated_at');
            $table->string('ai_prompt_version', 50)->nullable()->after('ai_score');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_generation_logs');
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['ai_generated_at', 'ai_score', 'ai_prompt_version']);
        });
    }
};
