<?php

namespace App\Services\Seo;

use App\Models\Product;
use App\Services\Ai\AiManager;

/**
 * AI-powered SEO meta generator.
 * Ported from CPA_SEO_Tools::build_seo_meta_prompt() + ajax_generate_seo_meta.
 */
class AiMetaGenerator
{
    public function __construct(private AiManager $ai) {}

    /**
     * Generate 3 title options, focus keyword, meta description, quick wins, and internal link targets.
     */
    public function generate(Product $product): array
    {
        $seo = $product->seo;
        $existingKeyword = $seo?->focus_keyword ?? '';
        $existingTitle = $seo?->title ?? '';

        $prompt = "Generate SEO metadata for this product:\n\n"
            . "Product: {$product->title}\n"
            . "Brand: {$product->brand}\n"
            . "Type: {$product->type}\n"
            . "Current content excerpt: " . ($product->excerpt ?: 'N/A') . "\n\n"
            . ($existingKeyword ? "Existing focus keyword: {$existingKeyword}\n" : '')
            . ($existingTitle ? "Existing SEO title: {$existingTitle}\n" : '')
            . "\nReturn JSON with:\n"
            . "- title_options: array of 3 SEO title options (45-60 chars each, include focus keyword)\n"
            . "- recommended_title: best title from the options\n"
            . "- focus_keyword: the primary keyword to target\n"
            . "- meta_description: click-optimized meta description (140-160 chars)\n"
            . "- quick_wins: array of 3-5 quick SEO improvements for this product\n"
            . "- internal_link_targets: array of 3-5 related product names worth linking to";

        return $this->ai->client()->generateJson(
            'You are an expert SEO strategist for a camera review website. Output valid JSON only.',
            $prompt
        );
    }

    /**
     * Apply selected SEO meta to the product.
     */
    public function apply(Product $product, array $metaPackage): void
    {
        $product->seo()->updateOrCreate(
            ['product_id' => $product->id],
            [
                'focus_keyword' => $metaPackage['focus_keyword'] ?? null,
                'title' => $metaPackage['recommended_title'] ?? ($metaPackage['title_options'][0] ?? null),
                'description' => $metaPackage['meta_description'] ?? null,
            ]
        );

        // Save quick wins and link targets to pipeline
        $product->pipeline()->updateOrCreate(
            ['product_id' => $product->id],
            array_merge(
                $product->pipeline ? $product->pipeline->only(['pipeline_stage', 'focus_keyword', 'output_format', 'prompt_profile']) : [],
                [
                    'seo_quick_wins' => !empty($metaPackage['quick_wins']) ? json_encode($metaPackage['quick_wins']) : null,
                    'internal_link_suggestions' => !empty($metaPackage['internal_link_targets']) ? json_encode($metaPackage['internal_link_targets']) : null,
                ]
            )
        );
    }
}
