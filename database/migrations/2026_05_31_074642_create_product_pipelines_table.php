<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_pipeline', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->unique()->constrained('products')->cascadeOnDelete();
            $table->string('pipeline_stage')->nullable();
            $table->string('focus_keyword')->nullable();
            $table->string('seo_intent')->nullable();
            $table->text('gap_brief')->nullable();
            $table->string('gap_quality_gate')->nullable();
            $table->string('ai_overview_package')->nullable();
            $table->string('output_format')->nullable();
            $table->string('prompt_profile')->nullable();
            $table->string('schema_type_hint')->nullable();
            $table->text('internal_link_suggestions')->nullable();
            $table->text('seo_quick_wins')->nullable();
            $table->text('seo_internal_targets')->nullable();
            $table->timestamp('seo_last_updated')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_pipeline');
    }
};
