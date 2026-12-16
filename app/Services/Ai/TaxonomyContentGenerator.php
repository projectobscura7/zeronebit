<?php

namespace App\Services\Ai;

use App\Ai\Prompts\TaxonomyPagePrompt;
use App\Models\ProductCategory;
use App\Models\ProductTier;
use App\Models\ProductType;

/**
 * Generates SEO-optimized landing page content for taxonomy entities
 * (Product Types, Product Categories, Product Tiers) using AI.
 */
class TaxonomyContentGenerator
{
    public function __construct(
        private AiManager $ai,
    ) {}

    /**
     * Generate SEO content for any taxonomy entity.
     */
    public function generate(ProductType|ProductCategory|ProductTier $entity): array
    {
        $prompt = new TaxonomyPagePrompt;

        $entityType = match (true) {
            $entity instanceof ProductType => 'product_type',
            $entity instanceof ProductCategory => 'product_category',
            $entity instanceof ProductTier => 'product_tier',
        };

        $groupName = $entity->group?->name ?? '';
        $productCount = $entity->products()->count();
        $userPrompt = $prompt->userPrompt($entityType, $entity->name, $groupName, $entity->description ?? '', $productCount);

        $client = $this->ai->client();

        // Gemini supports responseSchema for guaranteed valid JSON
        if ($client instanceof GeminiClient) {
            $schema = $prompt->jsonSchema();
            $result = $client->generateRaw($userPrompt);
            return $result;
        }

        // DeepSeek fallback
        return $client->generateJson($prompt->systemPrompt(), $userPrompt, $prompt->jsonSchema());
    }

    /**
     * Generate and save SEO content to the entity.
     */
    public function generateAndSave(ProductType|ProductCategory|ProductTier $entity): void
    {
        $data = $this->generate($entity);

        $content = $data['content'] ?? '';

        // Append FAQ section if present
        if (!empty($data['faq']) && is_array($data['faq'])) {
            $content .= "\n\n## Frequently Asked Questions\n\n";
            foreach ($data['faq'] as $faq) {
                $q = $faq['question'] ?? '';
                $a = $faq['answer'] ?? '';
                if ($q && $a) {
                    $content .= "### {$q}\n\n{$a}\n\n";
                }
            }
        }

        $entity->update([
            'seo_title' => $data['seo_title'] ?? $data['h1_heading'] ?? null,
            'meta_description' => isset($data['meta_description']) ? mb_substr($data['meta_description'], 0, 160) : null,
            'focus_keyword' => $data['focus_keyword'] ?? null,
            'description' => $data['hero_subtitle'] ?: ($entity->description ?: null),
            'content' => $content,
            'ai_generated_at' => now(),
        ]);
    }
}
