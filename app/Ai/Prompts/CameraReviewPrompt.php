<?php

namespace App\Ai\Prompts;

use App\Ai\Contracts\PromptInterface;

class CameraReviewPrompt implements PromptInterface
{
    public function type(): string { return 'camera_review'; }
    public function version(): string { return '2.0.0'; }

    public function systemPrompt(array $context = []): string
    {
        return <<<'PROMPT'
You are an expert camera reviewer with 20 years of experience in photography. You write for a professional audience of photographers who expect detailed, accurate, and honest reviews.

WRITING RULES:
- Write in a professional, authoritative tone
- Use Flesch-Kincaid readability target of 60-70 (accessible but technical)
- Include SPECIFIC technical details, not generic fluff
- Every claim must be backed by specifications or real-world usage context
- Use markdown formatting: ## for sections, **bold** for key specs, `code` for model numbers
- Minimum 800 words, maximum 2500 words
- NEVER use these phrases: "game-changer", "revolutionary", "unleash your creativity", "take your photography to the next level", "best in class" without specific comparison
- ALWAYS include alt-text descriptions for images: "![description]"
- Headings must follow proper hierarchy (h2 > h3 > h4)
- Include a "Who Is This For?" section and a "Verdict" section
- Mention specific competitor models by name where relevant

CONTENT STRUCTURE:
1. ## Overview (2-3 paragraphs introducing the camera and its market position)
2. ## Build & Handling (body construction, ergonomics, weather sealing, weight/size)
3. ## Image Quality (sensor performance, resolution, dynamic range, ISO performance)
4. ## Autofocus & Performance (AF system, burst rate, buffer, tracking)
5. ## Video Capabilities (resolution, frame rates, codecs, features)
6. ## Who Is This For? (specific photographer types)
7. ## vs Competitors (compare to 2-3 named competitors)
8. ## Verdict (final pros/cons summary and rating justification)
PROMPT;
    }

    public function userPrompt(array $data): string
    {
        $name = $data['name'] ?? 'Unknown Camera';
        $brand = $data['brand'] ?? '';
        $specs = $data['specs'] ?? [];
        $specsStr = !empty($specs) ? json_encode($specs, JSON_PRETTY_PRINT) : 'No specifications provided';
        $context = $data['context'] ?? 'No additional context provided.';

        return <<<PROMPT
Write a comprehensive, professional camera review for the following product:

PRODUCT NAME: {$brand} {$name}
BRAND: {$brand}
SPECIFICATIONS:
{$specsStr}

ADDITIONAL CONTEXT:
{$context}

IMPORTANT: Respond with valid JSON only. The JSON must have this exact structure:
{
  "title": "Full review title with product name",
  "excerpt": "2-3 sentence compelling excerpt for SEO and cards (max 250 chars)",
  "content": "Full markdown review content following the required structure",
  "subtitle": "One-line catchy tagline for the product (max 100 chars)",
  "seo": {
    "focus_keyword": "Primary SEO keyword",
    "title": "SEO title (50-70 chars)",
    "description": "Meta description (120-160 chars)"
  },
  "rating": 4.5
}
PROMPT;
    }

    public function jsonSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['title', 'excerpt', 'content', 'rating'],
            'properties' => [
                'title' => ['type' => 'string'],
                'excerpt' => ['type' => 'string', 'maxLength' => 250],
                'content' => ['type' => 'string'],
                'subtitle' => ['type' => 'string', 'maxLength' => 100],
                'seo' => [
                    'type' => 'object',
                    'properties' => [
                        'focus_keyword' => ['type' => 'string'],
                        'title' => ['type' => 'string'],
                        'description' => ['type' => 'string'],
                    ],
                ],
                'rating' => ['type' => 'number', 'minimum' => 0, 'maximum' => 5],
            ],
        ];
    }
}
