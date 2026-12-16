<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Restore the four legacy page redirects whose destinations changed.
     *
     * The Phase 2 migration normalized and removed trailing-slash-only rows;
     * these four paths had genuinely wrong self-targets in the WordPress import.
     */
    public function up(): void
    {
        $rows = [
            '/camera-reviews' => '/gear-reviews',
            '/latest-reviews' => '/reviews',
            '/cookies' => '/cookie-policy',
            '/privacy-policy-2' => '/privacy-policy',
        ];

        foreach ($rows as $oldPath => $newPath) {
            $now = now();

            if (DB::table('redirects')->where('old_path', $oldPath)->exists()) {
                DB::table('redirects')->where('old_path', $oldPath)->update([
                    'new_path' => $newPath,
                    'status_code' => 301,
                    'updated_at' => $now,
                ]);

                continue;
            }

            DB::table('redirects')->insert([
                'old_path' => $oldPath,
                'new_path' => $newPath,
                'status_code' => 301,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('redirects')->whereIn('old_path', [
            '/camera-reviews',
            '/latest-reviews',
            '/cookies',
            '/privacy-policy-2',
        ])->delete();
    }
};
