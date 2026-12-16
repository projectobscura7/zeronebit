<?php
/**
 * Laravel Migration: products table (unified cameras + lenses + accessories)
 *
 * Copy this to: database/migrations/2026_05_30_000001_create_products_table.php
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('wp_id')->nullable()->index();
            $table->string('type'); // camera, lens, accessory
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('content')->nullable();
            $table->text('excerpt')->nullable();
            $table->string('brand')->nullable()->index();
            $table->decimal('rating', 3, 1)->nullable();
            $table->string('badge')->nullable();
            $table->string('subtitle')->nullable();
            $table->string('amazon_link')->nullable();
            $table->json('amazon_links_in_content')->nullable();
            $table->json('specs')->nullable();
            $table->string('thumbnail_url')->nullable();
            $table->timestamp('wp_created_at')->nullable();
            $table->timestamp('wp_modified_at')->nullable();
            $table->timestamps();
        });

        // Pages
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('wp_id')->nullable();
            $table->string('slug')->unique();
            $table->string('title');
            $table->text('content')->nullable();
            $table->timestamp('wp_created_at')->nullable();
            $table->timestamp('wp_modified_at')->nullable();
            $table->timestamps();
        });

        // Categories (built from scratch — WP had none)
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // Category-product pivot
        Schema::create('category_product', function (Blueprint $table) {
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->primary(['category_id', 'product_id']);
        });

        // Redirects
        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('old_path');
            $table->string('new_path');
            $table->integer('status_code')->default(301);
            $table->timestamps();
            $table->unique('old_path');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('redirects');
        Schema::dropIfExists('category_product');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('product_pipeline');
        Schema::dropIfExists('product_seo');
        Schema::dropIfExists('products');
        Schema::dropIfExists('pages');
    }
};
