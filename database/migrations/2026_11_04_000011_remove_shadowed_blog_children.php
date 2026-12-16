<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Remove the shadowed Blog child pages for Cameras/Lenses/Accessories.
     *
     * Their slugs collide with the real archive routes. The Blog mega menu and
     * mobile navigation now derive those links directly from ProductGroup.
     */
    public function up(): void
    {
        $pages = DB::table('pages')
            ->whereIn('id', [19, 20, 21])
            ->where('parent_id', 15)
            ->whereIn('slug', ['cameras', 'lenses', 'accessories'])
            ->get();

        foreach ($pages as $page) {
            if (DB::table('pages')->where('parent_id', $page->id)->exists()) {
                continue;
            }

            DB::table('pages')->where('id', $page->id)->delete();
        }
    }

    public function down(): void
    {
        // Removed navigation-only page rows cannot be reconstructed safely.
        // Restore from the database backup if this migration is rolled back.
    }
};
