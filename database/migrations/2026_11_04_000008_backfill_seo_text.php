<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Backfill blank SEO titles/descriptions from product data.
     *
     * 257 of 318 product_seo rows had text fields blank but already had an
     * seo_score. Preserve the score and fill the missing text; leave the focus
     * keyword blank so the SEO automation can still generate a real keyword.
     */
    public function up(): void
    {
        $rows = DB::table('product_seo')
            ->join('products', 'products.id', '=', 'product_seo.product_id')
            ->where(function ($query) {
                $query->whereNull('product_seo.title')->orWhere('product_seo.title', '');
            })
            ->orWhere(function ($query) {
                $query->whereNull('product_seo.description')->orWhere('product_seo.description', '');
            })
            ->orderBy('product_seo.id')
            ->get([
                'product_seo.id',
                'product_seo.title',
                'product_seo.description',
                'products.title as product_title',
                'products.excerpt',
                'products.content',
            ]);

        foreach ($rows as $row) {
            $updates = [];

            if (trim((string) $row->title) === '') {
                $title = Str::limit(Str::squish(strip_tags((string) $row->product_title)), 70, '');
                if ($title !== '') {
                    $updates['title'] = $title;
                }
            }

            if (trim((string) $row->description) === '') {
                $raw = trim((string) $row->excerpt) ?: strip_tags((string) $row->content);
                $description = Str::limit(Str::squish(strip_tags($raw)), 155, '');
                if ($description !== '') {
                    $updates['description'] = $description;
                }
            }

            if ($updates !== []) {
                DB::table('product_seo')->where('id', $row->id)->update($updates);
            }
        }
    }

    public function down(): void
    {
        // Content backfill; no safe generic rollback. Restore from the DB backup.
    }
};
