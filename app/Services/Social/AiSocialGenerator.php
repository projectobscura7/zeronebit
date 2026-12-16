<?php

namespace App\Services\Social;

use App\Models\Product;
use App\Services\Ai\AiManager;

class AiSocialGenerator
{
    public function __construct(private AiManager $ai) {}

    /**
     * Generate platform-optimized social content for a product.
     */
    public function generate(Product $product): array
    {
        $promptFn = __DIR__ . '/../../Ai/Prompts/cpa-prompts.php';
        if (!function_exists('cpa_social_prompt') && file_exists($promptFn)) {
            require_once $promptFn;
        }

        $systemPrompt = function_exists('cpa_social_prompt')
            ? cpa_social_prompt()
            : 'Generate social media content for this product as JSON.';

        $context = "Product: {$product->title}\n"
            . "Brand: " . ($product->brand ?? 'N/A') . "\n"
            . "Type: {$product->type}\n"
            . "Rating: " . ($product->rating ?? 'N/A') . "/5\n"
            . "Excerpt: " . ($product->excerpt ?? '') . "\n\n"
            . "Full Review:\n" . strip_tags((string)($product->content ?? ''));

        // Truncate if too long
        if (strlen($context) > 8000) {
            $context = substr($context, 0, 8000);
        }

        $client = $this->ai->client();
        $result = $client->generateRaw($systemPrompt . "\n\n" . $context);

        return array_merge([
            'youtube' => ['title' => '', 'description' => '', 'tags' => [], 'thumbnail_idea' => ''],
            'instagram' => ['caption' => '', 'hashtags' => [], 'carousel_ideas' => []],
            'tiktok' => ['hook' => '', 'script' => '', 'hashtags' => []],
            'facebook' => ['post' => '', 'link_description' => ''],
            'twitter' => ['thread' => []],
        ], $result ?? []);
    }
}
