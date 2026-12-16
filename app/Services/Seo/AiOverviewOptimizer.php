<?php

namespace App\Services\Seo;

use App\Models\Product;
use App\Services\Ai\AiManager;

/**
 * AI Overview / Featured Snippet optimizer.
 * Ported from CPA_SEO_Tools::build_ai_overview_prompt().
 */
class AiOverviewOptimizer
{
    public function __construct(private AiManager $ai) {}

    /**
     * Generate answer blocks, key takeaways, and FAQ for AI Overview visibility.
     */
    public function generate(Product $product): array
    {
        $seo = $product->seo;
        $keyword = $seo?->focus_keyword ?? $product->title;

        $prompt = "Create an AI Overview / Featured Snippet optimization package for this product:\n\n"
            . "Product: {$product->title}\n"
            . "Type: {$product->type}\n"
            . "Brand: {$product->brand}\n"
            . "Focus keyword: {$keyword}\n"
            . "Current excerpt: " . ($product->excerpt ?: 'N/A') . "\n\n"
            . "Return JSON with:\n"
            . "- direct_answer: a concise 40-60 word answer to the question \"What is {$product->title}?\"\n"
            . "- answer_blocks: array of 3 structured answer blocks (each with question + 50-80 word answer)\n"
            . "- key_takeaways: array of 4-6 bullet-point takeaways\n"
            . "- faq: array of 3-5 FAQ items (each with question and answer)\n"
            . "- people_also_ask: array of 3 related questions people also ask about this type of product";

        return $this->ai->client()->generateJson(
            'You are an expert in AI Overview and featured snippet optimization. Output valid JSON only.',
            $prompt
        );
    }

    /**
     * Save AI Overview data to product pipeline.
     */
    public function apply(Product $product, array $overviewPackage): void
    {
        $product->pipeline()->updateOrCreate(
            ['product_id' => $product->id],
            array_merge(
                $product->pipeline ? $product->pipeline->only(['pipeline_stage', 'focus_keyword', 'output_format', 'prompt_profile']) : [],
                [
                    'ai_overview_package' => json_encode($overviewPackage),
                    'seo_last_updated' => now(),
                ]
            )
        );
    }
}
