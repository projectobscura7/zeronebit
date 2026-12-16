<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_pipeline', function (Blueprint $table) {
            $table->json('internal_link_suggestions')->nullable()->change();
            $table->json('seo_quick_wins')->nullable()->change();
            $table->json('seo_internal_targets')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('product_pipeline', function (Blueprint $table) {
            $table->text('internal_link_suggestions')->nullable()->change();
            $table->text('seo_quick_wins')->nullable()->change();
            $table->text('seo_internal_targets')->nullable()->change();
        });
    }
};
