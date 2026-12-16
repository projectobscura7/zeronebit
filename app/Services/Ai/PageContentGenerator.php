<?php

namespace App\Services\Ai;

use App\Models\Page;

class PageContentGenerator
{
    public function __construct(private AiManager $ai) {}

    public function generate(Page $page): array
    {
        $prompt = "Generate SEO metadata and a meta description for this page:\n\n"
            . "Page title: {$page->title}\n"
            . "Current content excerpt: " . ($page->content ? substr(strip_tags($page->content), 0, 300) : 'N/A') . "\n\n"
            . "Return valid JSON with:\n"
            . "- seo_title: SEO-optimized title tag (45-60 chars, include the page title)\n"
            . "- meta_description: Click-optimized meta description (140-160 chars)\n"
            . "- focus_keyword: Primary keyword phrase to target (2-4 words)";

        return $this->ai->client()->generateJson(
            'You are an expert SEO strategist. Output valid JSON only.',
            $prompt
        );
    }

    public function generateAndSave(Page $page): void
    {
        $data = $this->generate($page);

        $page->update([
            'meta_title' => $data['seo_title'] ?? null,
            'meta_description' => $data['meta_description'] ?? null,
        ]);
    }
}
