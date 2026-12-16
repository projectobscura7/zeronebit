<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Remove exact duplicate product pairs and preserve their old URLs.
     *
     * Kept:   294 (Sony A7R IV), 305 (Sony E 16mm), 313 (Canon RF 35mm)
     * Removed: 297 (junk Amazon value), 303 (lower-rated duplicate), 316
     */
    public function up(): void
    {
        $duplicates = [
            297 => 294,
            303 => 305,
            316 => 313,
        ];

        DB::transaction(function () use ($duplicates) {
            foreach ($duplicates as $duplicateId => $keepId) {
                $duplicate = DB::table('products')->where('id', $duplicateId)->first();
                $keep = DB::table('products')->where('id', $keepId)->first();

                if (! $duplicate || ! $keep) {
                    continue;
                }

                $oldPath = $this->productPath($duplicate);
                $newPath = $this->productPath($keep);

                $this->rememberRedirect($oldPath, $newPath);

                // Preserve social scheduling history under the canonical product.
                DB::table('social_posts')
                    ->where('product_id', $duplicateId)
                    ->update(['product_id' => $keepId, 'updated_at' => now()]);

                // Remove dependent analytics rows explicitly where the FK does
                // not guarantee the behavior we want.
                DB::table('affiliate_clicks')->where('product_id', $duplicateId)->delete();
                DB::table('category_product')->where('product_id', $duplicateId)->delete();
                DB::table('video_jobs')->where('product_id', $duplicateId)->delete();

                // product_seo and product_pipeline cascade on delete.
                DB::table('products')->where('id', $duplicateId)->delete();
            }
        });
    }

    public function down(): void
    {
        // Deleted product rows cannot be reconstructed here; restore from the
        // database backup if this migration must be rolled back.
        DB::table('redirects')->whereIn('old_path', [
            '/cameras/sony-a7r-iv-high-resolution-mirrorless-2',
            '/lenses/sony-e-16mm-f-2-8-wide-angle-lens',
            '/lenses/canon-rf-35mm-f1-8-macro-review',
        ])->delete();
    }

    private function productPath(object $product): string
    {
        return match ($product->type) {
            'camera' => '/cameras/'.$product->slug,
            'lens' => '/lenses/'.$product->slug,
            'accessory' => '/accessories/'.$product->slug,
            default => '/products/'.$product->slug,
        };
    }

    private function rememberRedirect(string $oldPath, string $newPath): void
    {
        if ($oldPath === $newPath) {
            return;
        }

        $exists = DB::table('redirects')->where('old_path', $oldPath)->exists();
        $now = now();

        if ($exists) {
            DB::table('redirects')->where('old_path', $oldPath)->update([
                'new_path' => $newPath,
                'status_code' => 301,
                'updated_at' => $now,
            ]);

            return;
        }

        DB::table('redirects')->insert([
            'old_path' => $oldPath,
            'new_path' => $newPath,
            'status_code' => 301,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
};
