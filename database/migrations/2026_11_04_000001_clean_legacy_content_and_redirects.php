<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Normalize WordPress-era redirects and clean import artifacts from content.
     *
     * Data-only migration. The pre-cleanup database is backed up at
     * storage/app/cleanup-backup/2026-11-04/db/.
     */
    public function up(): void
    {
        // 1. Normalize redirect paths: remove trailing slashes (except root).
        DB::table('redirects')->orderBy('id')->chunkById(100, function ($rows) {
            foreach ($rows as $row) {
                $old = $this->normalizePath($row->old_path);
                $new = $this->normalizePath($row->new_path);

                if ($old !== $row->old_path || $new !== $row->new_path) {
                    DB::table('redirects')->where('id', $row->id)->update([
                        'old_path' => $old,
                        'new_path' => $new,
                    ]);
                }
            }
        });

        // 2. Point old WordPress paths at the current pages/routes. This runs
        // before self-redirect cleanup so corrected targets are preserved.
        $targetFixes = [
            '/camera-reviews' => '/gear-reviews',
            '/latest-reviews' => '/reviews',
            '/cookies' => '/cookie-policy',
            '/privacy-policy-2' => '/privacy-policy',
        ];

        foreach ($targetFixes as $oldPath => $newPath) {
            DB::table('redirects')->where('old_path', $oldPath)->update(['new_path' => $newPath]);
        }

        // 3. Trailing-slash-only rows (e.g. /accessories/foo/ -> /accessories/foo)
        // are canonicalization, not path changes. HandleRedirects canonicalizes
        // these generically, so keep the table limited to meaningful redirects.
        DB::table('redirects')->whereColumn('old_path', 'new_path')->delete();

        // 4. Strip Gutenberg comments and rewrite stale hosts in product content.
        DB::table('products')->orderBy('id')->chunkById(50, function ($products) {
            foreach ($products as $product) {
                $content = $this->cleanContent((string) $product->content);

                if ($content !== (string) $product->content) {
                    DB::table('products')->where('id', $product->id)->update(['content' => $content]);
                }
            }
        });

        // 4. The same cleanup for page content (notably the unused Blog page body).
        DB::table('pages')->orderBy('id')->chunkById(50, function ($pages) {
            foreach ($pages as $page) {
                $content = $this->cleanContent((string) $page->content);

                if ($content !== (string) $page->content) {
                    DB::table('pages')->where('id', $page->id)->update(['content' => $content]);
                }
            }
        });
    }

    public function down(): void
    {
        // Data cleanup migration. Restore from the database backup if needed.
    }

    private function normalizePath(?string $path): string
    {
        $path = '/' . trim((string) $path, '/');

        return $path === '/' ? '/' : rtrim($path, '/');
    }

    private function cleanContent(string $content): string
    {
        if ($content === '') {
            return $content;
        }

        // Gutenberg block comments, including self-closing and closing forms.
        $content = preg_replace('/<!--\s*\/?wp:.*?-->/s', '', $content) ?? $content;

        // Old WordPress singular permalinks -> current plural routes.
        $content = preg_replace(
            '#https?://(?:www\.)?zeronebit\.com/camera/([^"\'\s<>]+?)/?(?=["\'\s<>]|$)#i',
            '/cameras/$1',
            $content
        ) ?? $content;

        $content = preg_replace(
            '#https?://(?:www\.)?zeronebit\.com/lens/([^"\'\s<>]+?)/?(?=["\'\s<>]|$)#i',
            '/lenses/$1',
            $content
        ) ?? $content;

        // Imported related-product links pointed at the old local dev server.
        $content = str_replace(
            ['http://localhost:8080', 'https://localhost:8080'],
            '',
            $content
        );

        return $content;
    }
};
