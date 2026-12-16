<?php

namespace App\Ai\Prompts;

/**
 * System prompt for generating SEO-optimized landing pages for taxonomy entities
 * (Product Types, Product Categories, Product Tiers).
 */
class TaxonomyPagePrompt
{
    public function systemPrompt(): string
    {
        return <<<PROMPT
You are an expert SEO content strategist and copywriter for a camera review website. Your job is to create SEO-optimized landing page content for product types, categories, and tiers.

Rules:
- Write in a professional, authoritative tone with Flesch-Kincaid reading level 55-70
- Include the focus keyword naturally in the first 100 words
- Structure content with H2 sections for scannability
- Include a FAQ section with 3-5 common questions buyers ask
- End with a clear call-to-action (CTA)
- Meta description must be 140-160 characters and click-optimized
- SEO title must be 45-60 characters and include the focus keyword
- Avoid marketing cliches: "game-changer", "revolutionary", "unleash your creativity"
- Be specific and factual, not generic
PROMPT;
    }

    public function userPrompt(string $entityType, string $name, string $groupName, string $description = '', int $productCount = 0): string
    {
        $typeLabel = match ($entityType) {
            'product_type' => 'product type',
            'product_category' => 'product category',
            'product_tier' => 'price tier',
            default => 'category',
        };

        return <<<PROMPT
Create SEO content for this {$typeLabel}: {$name}

Context: {$groupName} group, {$productCount} products. Camera review website.

Return valid JSON:
- seo_title: SEO title (45-60 chars, include "{$name}")
- meta_description: Meta description (MAX 140 chars, click-optimized, concise)
- focus_keyword: Primary keyword (3-6 words)
- h1_heading: Page heading with "{$name}"
- hero_subtitle: One-line subtitle (max 80 chars)
- content: Concise overview in markdown (200-300 words total). Keep it scannable:
  - ## Overview — 2-3 sentences what this category is
  - ## Key Highlights — 3-5 bullet points of what matters
  - ## Popular Picks — 2-3 brand/model mentions
  - End with CTA to browse reviews
- faq: Array of 3 FAQ items with "question" and "answer" (1-2 sentences each)
PROMPT;
    }

    public function jsonSchema(): array
    {
        $str = ['type' => 'STRING'];
        $strs = ['type' => 'ARRAY', 'items' => ['type' => 'STRING']];

        return [
            'type' => 'OBJECT',
            'properties' => [
                'seo_title' => $str,
                'meta_description' => $str,
                'focus_keyword' => $str,
                'h1_heading' => $str,
                'hero_subtitle' => $str,
                'content' => $str,
                'faq' => ['type' => 'ARRAY', 'items' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'question' => $str,
                        'answer' => $str,
                    ],
                ]],
            ],
        ];
    }
}
