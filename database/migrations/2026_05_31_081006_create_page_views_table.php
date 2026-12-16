<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_views', function (Blueprint $table) {
            $table->id();
            $table->string('url');
            $table->string('route_name')->nullable();
            $table->string('entity_type')->nullable()->index();  // product, page, category, search
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('ip_hash', 64)->index();
            $table->text('user_agent')->nullable();
            $table->string('referer')->nullable();
            $table->string('session_id', 64)->index();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['entity_type', 'entity_id']);
            $table->index(['entity_type', 'created_at']);
        });

        // Add view/click counts to products
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('view_count')->default(0)->after('ai_prompt_version');
            $table->unsignedInteger('click_count')->default(0)->after('view_count');
            $table->timestamp('last_viewed_at')->nullable()->after('click_count');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_views');
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['view_count', 'click_count', 'last_viewed_at']);
        });
    }
};
