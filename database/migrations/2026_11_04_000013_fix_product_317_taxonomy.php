<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Fix the one cross-group taxonomy assignment and re-run the publication
     * set. Product 317 (GoPro MAX 2, camera group) was assigned a lens category
     * (48) and an accessory tier (31).
     */
    public function up(): void
    {
        DB::transaction(function () {
            DB::table('products')
                ->where('id', 317)
                ->where('product_group_id', 1)
                ->where('product_category_id', 48)
                ->where('product_tier_id', 31)
                ->update([
                    'product_category_id' => 40, // camera-vlogging-content-creation
                    'product_tier_id' => 23,     // camera-high-end-premium
                ]);

            $relationships = [
                'product_types' => 'product_type_id',
                'product_categories' => 'product_category_id',
                'product_tiers' => 'product_tier_id',
            ];

            foreach ($relationships as $table => $column) {
                $usedIds = DB::table('products')
                    ->whereNotNull($column)
                    ->distinct()
                    ->pluck($column)
                    ->all();

                if ($usedIds !== []) {
                    DB::table($table)->whereIn('id', $usedIds)->update(['status' => 'published']);
                }
            }

            if (! DB::table('products')->where('product_category_id', 48)->exists()) {
                DB::table('product_categories')->where('id', 48)->update(['status' => 'draft']);
            }

            if (! DB::table('products')->where('product_tier_id', 31)->exists()) {
                DB::table('product_tiers')->where('id', 31)->update(['status' => 'draft']);
            }
        });
    }

    public function down(): void
    {
        // Taxonomy data correction; no automatic rollback.
    }
};
