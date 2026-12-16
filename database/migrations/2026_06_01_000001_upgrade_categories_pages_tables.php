<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Categories — add icon, image, sort_order, product_group_id
        Schema::table('categories', function (Blueprint $table) {
            if (!Schema::hasColumn('categories', 'icon')) {
                $table->string('icon')->nullable()->after('description');
            }
            if (!Schema::hasColumn('categories', 'image')) {
                $table->string('image')->nullable()->after('icon');
            }
            if (!Schema::hasColumn('categories', 'sort_order')) {
                $table->integer('sort_order')->default(0)->after('image');
            }
            if (!Schema::hasColumn('categories', 'product_group_id')) {
                $table->foreignId('product_group_id')->nullable()->after('sort_order')->constrained()->nullOnDelete();
            }
        });

        // Pages — add status, SEO, featured image, template
        Schema::table('pages', function (Blueprint $table) {
            if (!Schema::hasColumn('pages', 'status')) {
                $table->string('status')->default('published')->after('content');
            }
            if (!Schema::hasColumn('pages', 'meta_title')) {
                $table->string('meta_title')->nullable()->after('status');
            }
            if (!Schema::hasColumn('pages', 'meta_description')) {
                $table->text('meta_description')->nullable()->after('meta_title');
            }
            if (!Schema::hasColumn('pages', 'featured_image')) {
                $table->string('featured_image')->nullable()->after('meta_description');
            }
            if (!Schema::hasColumn('pages', 'template')) {
                $table->string('template')->default('default')->after('featured_image');
            }
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn(['icon', 'image', 'sort_order', 'product_group_id']);
        });
        Schema::table('pages', function (Blueprint $table) {
            $table->dropColumn(['status', 'meta_title', 'meta_description', 'featured_image', 'template']);
        });
    }
};
