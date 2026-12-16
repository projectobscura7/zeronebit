<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Make taxonomies that are actually assigned to products publicly
     * reachable. Zero-product placeholder nodes stay as drafts.
     *
     * The schema historically mixed string ("draft"/"published") and boolean
     * ("1") status values; normalize the ones we touch.
     */
    public function up(): void
    {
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

            DB::table($table)
                ->whereNotIn('id', $usedIds ?: [0])
                ->where('status', '1')
                ->update(['status' => 'draft']);
        }
    }

    public function down(): void
    {
        // Publication-state cleanup; no safe generic rollback.
    }
};
