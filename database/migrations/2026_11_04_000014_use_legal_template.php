<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Render the three footer legal documents with the dedicated legal layout.
     */
    public function up(): void
    {
        DB::table('pages')
            ->whereIn('slug', ['privacy-policy', 'terms-of-service', 'cookie-policy'])
            ->update(['template' => 'legal', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('pages')
            ->whereIn('slug', ['privacy-policy', 'terms-of-service', 'cookie-policy'])
            ->where('template', 'legal')
            ->update(['template' => 'default', 'updated_at' => now()]);
    }
};
