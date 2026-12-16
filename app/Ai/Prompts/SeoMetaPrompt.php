<?php

namespace App\Ai\Prompts;

use App\Ai\Contracts\PromptInterface;

class SeoMetaPrompt implements PromptInterface
{
    public function type(): string { return 'seo_meta'; }
    public function version(): string { return '1.0.0'; }

    public function systemPrompt(array $context = []): string
    {
        return <<<'PROMPT'
You are an SEO expert specializing in photography and camera review websites. Generate SEO metadata that drives organic traffic while accurately representing the content.

RULES:
- Focus keyword must be a phrase people actually search for
- SEO title: 50-70 characters, include focus keyword near the beginning
- Meta description: 120-160 characters, include a compelling reason to click, use action words
- Never use ALL CAPS except for brand names (SONY, Canon, etc.)
- Include the year if relevant (e.g., "2026 Review")
- Avoid keyword stuffing
PROMPT;
    }

    public function userPrompt(array $data): string
    {
        $name = $data['name'] ?? '';
        $brand = $data['brand'] ?? '';
        $type = $data['type'] ?? 'camera';

        return <<<PROMPT
Generate SEO metadata for this {$type} review:

Product: {$brand} {$name}
Type: {$type}

Respond with valid JSON only:
{
  "focus_keyword": "primary keyword phrase",
  "title": "SEO optimized title",
  "description": "Compelling meta description"
}
PROMPT;
    }

    public function jsonSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['focus_keyword', 'title', 'description'],
            'properties' => [
                'focus_keyword' => ['type' => 'string'],
                'title' => ['type' => 'string', 'minLength' => 30, 'maxLength' => 70],
                'description' => ['type' => 'string', 'minLength' => 70, 'maxLength' => 160],
            ],
        ];
    }
}
