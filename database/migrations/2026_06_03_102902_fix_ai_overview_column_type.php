<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_pipeline', function (Blueprint $table) {
            $table->text('ai_overview_package')->nullable()->change();
            $table->text('schema_type_hint')->nullable()->change();
            $table->text('output_format')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('product_pipeline', function (Blueprint $table) {
            $table->string('ai_overview_package')->nullable()->change();
            $table->string('schema_type_hint')->nullable()->change();
            $table->string('output_format')->nullable()->change();
        });
    }
};
