<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Product Groups (camera, lens, accessory, drone, etc.)
        Schema::create('product_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('icon')->nullable();
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // Product Types — what it IS mechanically (belongs to a group)
        Schema::create('product_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_group_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('icon')->nullable();
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // Product Categories — sensor class / use case / focal range (belongs to a group)
        Schema::create('product_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_group_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('icon')->nullable();
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // Product Tiers — price/quality level (belongs to a group)
        Schema::create('product_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_group_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('icon')->nullable();
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // Add taxonomy columns to products table
        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('product_group_id')->nullable()->after('type')->constrained()->nullOnDelete();
            $table->foreignId('product_type_id')->nullable()->after('product_group_id')->constrained()->nullOnDelete();
            $table->foreignId('product_category_id')->nullable()->after('product_type_id')->constrained()->nullOnDelete();
            $table->foreignId('product_tier_id')->nullable()->after('product_category_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_tier_id');
            $table->dropConstrainedForeignId('product_category_id');
            $table->dropConstrainedForeignId('product_type_id');
            $table->dropConstrainedForeignId('product_group_id');
        });
        Schema::dropIfExists('product_tiers');
        Schema::dropIfExists('product_categories');
        Schema::dropIfExists('product_types');
        Schema::dropIfExists('product_groups');
    }
};
