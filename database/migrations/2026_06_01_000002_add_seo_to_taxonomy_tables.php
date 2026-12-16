<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['product_types', 'product_categories', 'product_tiers'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                if (!Schema::hasColumn($table->getTable(), 'seo_title')) {
                    $table->string('seo_title', 70)->nullable();
                }
                if (!Schema::hasColumn($table->getTable(), 'meta_description')) {
                    $table->text('meta_description')->nullable();
                }
                if (!Schema::hasColumn($table->getTable(), 'focus_keyword')) {
                    $table->string('focus_keyword')->nullable();
                }
                if (!Schema::hasColumn($table->getTable(), 'content')) {
                    $table->longText('content')->nullable();
                }
                if (!Schema::hasColumn($table->getTable(), 'image')) {
                    $table->string('image')->nullable();
                }
                if (!Schema::hasColumn($table->getTable(), 'status')) {
                    $table->string('status', 20)->default('draft');
                }
                if (!Schema::hasColumn($table->getTable(), 'ai_generated_at')) {
                    $table->timestamp('ai_generated_at')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['product_types', 'product_categories', 'product_tiers'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn([
                    'seo_title', 'meta_description', 'focus_keyword',
                    'content', 'image', 'status', 'ai_generated_at',
                ]);
            });
        }
    }
};
