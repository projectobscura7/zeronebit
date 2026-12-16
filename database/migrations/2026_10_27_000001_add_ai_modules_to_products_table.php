<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('products', 'ai_modules')) {
            Schema::table('products', function (Blueprint $table) {
                $table->json('ai_modules')->nullable()->after('specs');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'ai_modules')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('ai_modules');
            });
        }
    }
};
