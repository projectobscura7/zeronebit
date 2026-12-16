<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remove the legacy custom media path.
     *
     * The live media library is Spatie Media Library. The old ai_images table
     * was an abandoned custom media table, referenced only by social_posts.
     */
    public function up(): void
    {
        if (Schema::hasTable('social_posts') && Schema::hasColumn('social_posts', 'media_id')) {
            $foreignKeys = DB::select("
                SELECT CONSTRAINT_NAME
                FROM information_schema.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'social_posts'
                  AND COLUMN_NAME = 'media_id'
                  AND REFERENCED_TABLE_NAME IS NOT NULL
            ");

            foreach ($foreignKeys as $foreignKey) {
                Schema::table('social_posts', function (Blueprint $table) use ($foreignKey) {
                    $table->dropForeign($foreignKey->CONSTRAINT_NAME);
                });
            }

            Schema::table('social_posts', function (Blueprint $table) {
                $table->dropColumn('media_id');
            });
        }

        Schema::dropIfExists('ai_images');
    }

    public function down(): void
    {
        if (! Schema::hasTable('ai_images')) {
            Schema::create('ai_images', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
                $table->string('type')->default('ai_generated');
                $table->string('file_path');
                $table->string('original_url')->nullable();
                $table->text('prompt_used')->nullable();
                $table->string('provider')->default('imagen');
                $table->string('resolution')->nullable();
                $table->string('style')->nullable();
                $table->string('platform')->nullable();
                $table->string('alt_text')->nullable();
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('social_posts') && ! Schema::hasColumn('social_posts', 'media_id')) {
            Schema::table('social_posts', function (Blueprint $table) {
                $table->foreignId('media_id')->nullable()->after('content')->constrained('ai_images')->nullOnDelete();
            });
        }
    }
};
