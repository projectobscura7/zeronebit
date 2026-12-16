<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Restore the human-readable /sitemap page and keep /sitemap.xml as the
     * machine-readable crawler feed.
     */
    public function up(): void
    {
        DB::table('redirects')->where('old_path', '/sitemap')->delete();

        DB::table('pages')->where('slug', 'sitemap')->update([
            'title' => 'Sitemap',
            'meta_title' => 'Sitemap | ZeroOneBit',
            'meta_description' => 'A complete index of ZeroOneBit reviews, buying guides, gear archives, and site pages.',
            'template' => 'sitemap',
            'status' => 'published',
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        $now = now();

        if (! DB::table('redirects')->where('old_path', '/sitemap')->exists()) {
            DB::table('redirects')->insert([
                'old_path' => '/sitemap',
                'new_path' => '/sitemap.xml',
                'status_code' => 301,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
};
