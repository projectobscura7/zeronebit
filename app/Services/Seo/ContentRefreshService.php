<?php

namespace App\Services\Seo;

use App\Models\Product;
use App\Services\Ai\AiManager;

/**
 * Content refresh brief generator.
 * Ported from CPA_SEO_Tools refresh methods.
 */
class ContentRefreshService
{
    public function __construct(private AiManager $ai) {}

    /**
     * Find stale products sorted by traffic/age impact.
     */
    public function getRefreshCandidates(int $months = 6, int $limit = 20): array
    {
        $cutoff = now()->subMonths($months);

        return Product::where(function ($q) use ($cutoff) {
            $q->whereNull('updated_at')
                ->orWhere('updated_at', '<', $cutoff);
        })
            ->whereNotNull('content')
            ->where('content', '!=', '')
            ->orderBy('updated_at')
            ->limit($limit)
            ->get()
            ->map(fn($p) => [
                'id' => $p->id,
                'slug' => $p->slug,
                'title' => $p->title,
                'type' => $p->type,
                'last_modified' => $p->updated_at?->diffForHumans() ?? 'Unknown',
                'age_months' => $p->updated_at?->diffInMonths(now()) ?? 0,
                'has_seo' => $p->seo && !empty($p->seo->focus_keyword),
            ])
            ->toArray();
    }

    /**
     * Generate a refresh brief for a specific product via AI.
     */
    public function generateRefreshBrief(Product $product): array
    {
        $contentExcerpt = strip_tags((string) $product->content);
        $contentExcerpt = mb_substr($contentExcerpt, 0, 500) ?: 'N/A';
        $seo = $product->seo;

        $prompt = "Generate a content refresh brief for this product review:\n\n"
            . "Product: {$product->title}\n"
            . "Type: {$product->type}\n"
            . "Brand: {$product->brand}\n"
            . "Focus keyword: " . ($seo?->focus_keyword ?? 'N/A') . "\n"
            . "Last modified: " . ($product->updated_at?->toDateString() ?? 'Unknown') . "\n"
            . "Current content excerpt: {$contentExcerpt}\n\n"
            . "Return JSON with:\n"
            . "- outdated_info: array of specific outdated claims or specs to update\n"
            . "- new_info_to_add: array of new information to include (new comparisons, updated specs, etc.)\n"
            . "- seo_improvements: array of SEO fixes to make\n"
            . "- suggested_title_update: optional new title if the current one is outdated\n"
            . "- priority: high, medium, or low";

        return $this->ai->client()->generateJson(
            'You are an expert content strategist specialized in review content. Output valid JSON only.',
            $prompt
        );
    }

    /**
     * Queue a refresh brief on the product's pipeline.
     */
    public function queueRefreshBrief(Product $product, array $brief): void
    {
        $product->pipeline()->updateOrCreate(
            ['product_id' => $product->id],
            array_merge(
                $product->pipeline ? $product->pipeline->only(['pipeline_stage', 'focus_keyword', 'output_format', 'prompt_profile']) : [],
                [
                    'pipeline_stage' => 'refresh_pending',
                    'gap_brief' => json_encode($brief),
                    'seo_last_updated' => now(),
                ]
            )
        );
    }
}
