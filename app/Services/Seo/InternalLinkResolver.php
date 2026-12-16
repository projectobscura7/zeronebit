<?php

namespace App\Services\Seo;

use App\Models\Product;
use Illuminate\Support\Str;

/**
 * Resolves [INTERNAL LINK: Product Name] placeholders and injects related links.
 * Ported from CPA_Post_Creator internal link methods.
 */
class InternalLinkResolver
{
    /**
     * Replace all [INTERNAL LINK: Name] placeholders with actual anchor tags.
     */
    public function resolve(string $content): string
    {
        $pattern = '/\[INTERNAL\s+LINK:\s*([^\]]+)\]/i';

        return preg_replace_callback($pattern, function (array $m): string {
            $name = trim((string) ($m[1] ?? ''));
            if ($name === '') return '';

            $product = $this->findByTitle($name) ?? $this->findBySearch($name);
            if (!$product) return htmlspecialchars($name);

            return '<a href="' . e($product->url()) . '" class="internal-link">' . e($product->title) . '</a>';
        }, $content) ?: $content;
    }

    /**
     * Post-creation: inject 2-4 related product links into content.
     */
    public function injectRelatedLinks(Product $product, string $productType): void
    {
        if (!$product->product_category_id && !$product->product_type_id) return;

        $related = Product::where('type', $productType)
            ->where('id', '!=', $product->id)
            ->whereNotNull('content')
            ->where('content', '!=', '')
            ->when($product->product_category_id, fn($q) => $q->where('product_category_id', $product->product_category_id))
            ->when($product->product_type_id, fn($q) => $q->where('product_type_id', $product->product_type_id))
            ->inRandomOrder()
            ->limit(4)
            ->get();

        if ($related->isEmpty()) return;

        $links = '<div class="related-products"><h3>Related Products</h3><ul>';
        foreach ($related as $r) {
            $links .= '<li><a href="' . e($r->url()) . '">' . e($r->title) . '</a></li>';
        }
        $links .= '</ul></div>';

        $content = $product->content . "\n" . $links;
        $product->updateQuietly(['content' => $content]);
    }

    // ─── Lookup ────────────────────────────────────────────────────────────────

    private function findByTitle(string $title): ?Product
    {
        $normalized = trim(preg_replace('/\s+/', ' ', $title) ?: '');
        return Product::where('title', $normalized)
            ->orWhere('title', 'LIKE', '%' . $normalized . '%')
            ->first();
    }

    private function findBySearch(string $name): ?Product
    {
        $words = array_values(array_filter(explode(' ', $name), fn($w) => strlen($w) > 2));
        if (empty($words)) return null;

        $query = Product::query();
        foreach ($words as $word) {
            $query->orWhere('title', 'LIKE', '%' . $word . '%');
        }
        return $query->first();
    }
}
