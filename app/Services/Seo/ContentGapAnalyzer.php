<?php

namespace App\Services\Seo;

use App\Models\Product;
use App\Services\Ai\AiManager;

/**
 * Content gap analysis — AI-powered topic discovery.
 * Ported from CPA_SEO_Tools gap analysis methods.
 */
class ContentGapAnalyzer
{
    public function __construct(private AiManager $ai) {}

    /**
     * Get content inventory for gap analysis.
     */
    public function getContentInventory(int $limit = 140): array
    {
        return Product::select('id', 'type', 'title', 'brand')
            ->orderByDesc('updated_at')
            ->limit($limit)
            ->get()
            ->map(fn($p) => [
                'id' => $p->id,
                'type' => $p->type,
                'title' => $p->title,
                'brand' => $p->brand,
            ])
            ->toArray();
    }

    /**
     * Analyze content gaps via AI.
     * Returns gap ideas (topics not yet covered in the site inventory).
     */
    public function analyzeGaps(int $limit = 140): array
    {
        $inventory = $this->getContentInventory($limit);

        $inventorySummary = '';
        foreach ($inventory as $item) {
            $inventorySummary .= "- [{$item['type']}] {$item['title']}" . ($item['brand'] ? " ({$item['brand']})" : '') . "\n";
        }

        $prompt = "You are a content strategist for a camera review website. Analyze this content inventory and identify gaps — important topics, products, or buying guides that are missing.\n\n"
            . "Current inventory ({$limit} most recent items):\n{$inventorySummary}\n\n"
            . "Return JSON with:\n"
            . "- gap_ideas: array of 5-12 gap ideas, each with:\n"
            . "  - topic: suggested topic title\n"
            . "  - type: camera, lens, or accessory\n"
            . "  - rationale: why this topic is missing/important (1 sentence)\n"
            . "  - estimated_search_volume: low, medium, or high\n"
            . "  - suggested_focus_keyword: a good target keyword\n"
            . "- site_strengths: array of 3 things the site covers well\n"
            . "- site_weaknesses: array of 3 things the site should add";

        return $this->ai->client()->generateJson(
            'You are an expert content strategist. Output valid JSON only.',
            $prompt
        );
    }

    /**
     * Generate full content briefs from gap ideas.
     */
    public function generateBulkBriefs(array $gapIdeas): array
    {
        $ideasList = '';
        foreach ($gapIdeas as $i => $idea) {
            $ideasList .= ($i + 1) . ". {$idea['topic']} ({$idea['type']}) — {$idea['rationale']}\n";
        }

        $prompt = "Generate detailed content briefs for these gap topics:\n\n{$ideasList}\n\n"
            . "Return JSON with:\n"
            . "- briefs: array of content briefs, each with:\n"
            . "  - title: the article title\n"
            . "  - slug: URL-friendly slug\n"
            . "  - type: camera, lens, or accessory\n"
            . "  - focus_keyword: primary keyword\n"
            . "  - excerpt: 150-char meta description\n"
            . "  - h2_outline: array of 5-8 H2 headings\n"
            . "  - target_word_count: number\n"
            . "  - internal_link_targets: array of related product names to link to";

        return $this->ai->client()->generateJson(
            'You are an expert content planner for a camera review website. Output valid JSON only.',
            $prompt
        );
    }

    /**
     * Create draft products from content briefs.
     */
    public function createGapDrafts(array $briefs): array
    {
        $created = [];
        foreach ($briefs as $brief) {
            $product = Product::create([
                'type' => $brief['type'] ?? 'camera',
                'title' => $brief['title'],
                'slug' => $brief['slug'] ?? strtolower(trim(preg_replace('/[^a-z0-9]+/', '-', $brief['title']), '-')),
                'excerpt' => $brief['excerpt'] ?? null,
                'ai_generated_at' => now(),
                'ai_prompt_version' => 'gap_draft_1.0',
            ]);

            $product->seo()->create([
                'focus_keyword' => $brief['focus_keyword'] ?? null,
                'description' => $brief['excerpt'] ?? null,
            ]);

            $product->pipeline()->create([
                'pipeline_stage' => 'discovered',
                'focus_keyword' => $brief['focus_keyword'] ?? null,
                'gap_brief' => json_encode($brief),
            ]);

            $created[] = ['id' => $product->id, 'title' => $product->title];
        }
        return $created;
    }
}
