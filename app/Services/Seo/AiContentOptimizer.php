<?php

namespace App\Services\Seo;

use App\Models\Product;
use App\Services\Ai\AiManager;
use Illuminate\Support\Str;

class AiContentOptimizer
{
    public function __construct(private AiManager $ai) {}

    /**
     * Optimize product content for better SEO.
     * Returns new content + excerpt + list of changes made.
     */
    public function optimize(Product $product, array $suggestions = []): array
    {
        $seo = $product->seo;
        $keyword = $seo?->focus_keyword ?? '';

        $suggestionText = '';
        if (!empty($suggestions)) {
            $suggestionText = "Improvements needed:\n";
            foreach ($suggestions as $s) {
                $suggestionText .= "- " . ($s['label'] ?? $s['message'] ?? '') . "\n";
            }
        }

        $currentContent = strip_tags(Str::markdown($product->content ?? ''));

        $systemPrompt = 'You are an expert SEO content optimizer for a photography review website. Rewrite content to improve SEO while preserving all factual information, specifications, opinions, and ratings. Output valid JSON only.';

        $prompt = "Optimize this product review for SEO.\n\n"
            . "Product: {$product->title}\n"
            . "Brand: " . ($product->brand ?? 'N/A') . "\n"
            . "Type: {$product->type}\n"
            . "Current rating: " . ($product->rating ?? 'N/A') . "/5\n"
            . "Focus keyword: " . ($keyword ?: 'auto-detect from content') . "\n"
            . ($suggestionText ? "\n{$suggestionText}\n" : '')
            . "\nCurrent content:\n{$currentContent}\n\n"
            . "REQUIREMENTS:\n"
            . "- Add focus keyword naturally in first 100 words\n"
            . "- Add 3-5 internal link opportunities (mark as [[link suggestion]])\n"
            . "- Ensure H2 sections have H3 sub-sections where appropriate\n"
            . "- Keep all product specs, ratings, and factual claims unchanged\n"
            . "- Improve readability: shorter paragraphs, better flow\n"
            . "- Optimize excerpt to 145-155 chars with keyword in first 60 chars\n"
            . "- Return full rewritten content in markdown\n\n"
            . "Return JSON:\n"
            . '{"content":"full rewritten markdown","excerpt":"SEO excerpt","changes_made":["change 1","change 2"]}';

        $client = $this->ai->client();
        $result = $client->generateRaw($systemPrompt . "\n\n" . $prompt);

        return array_merge([
            'content' => $product->content ?? '',
            'excerpt' => $product->excerpt ?? '',
            'changes_made' => [],
        ], $result ?? []);
    }

    /**
     * Apply optimized content to the product.
     */
    public function apply(Product $product, array $optimized): void
    {
        $updates = [];
        if (!empty($optimized['content'])) {
            $updates['content'] = $optimized['content'];
        }
        if (!empty($optimized['excerpt'])) {
            $updates['excerpt'] = $optimized['excerpt'];
        }
        if (!empty($updates)) {
            $updates['ai_generated_at'] = now();
        }
        $product->update($updates);

        // Mark in pipeline
        $product->pipeline()->updateOrCreate(
            ['product_id' => $product->id],
            array_merge(
                $product->pipeline ? $product->pipeline->only(['pipeline_stage', 'focus_keyword']) : [],
                ['seo_last_updated' => now(), 'content_optimized' => true]
            )
        );
    }
}
