<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The CMS "sitemap" page is shadowed by the reserved /sitemap route
     * exclusion. The public sitemap is served at /sitemap.xml.
     */
    public function up(): void
    {
        $now = now();

        if (DB::table('redirects')->where('old_path', '/sitemap')->exists()) {
            DB::table('redirects')->where('old_path', '/sitemap')->update([
                'new_path' => '/sitemap.xml',
                'status_code' => 301,
                'updated_at' => $now,
            ]);

            return;
        }

        DB::table('redirects')->insert([
            'old_path' => '/sitemap',
            'new_path' => '/sitemap.xml',
            'status_code' => 301,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('redirects')->where('old_path', '/sitemap')->delete();
    }
};
