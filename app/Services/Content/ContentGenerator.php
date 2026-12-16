<?php

namespace App\Services\Content;

use App\Models\Product;
use App\Services\Ai\AiManager;
use App\Services\Ai\GeminiClient;
use App\Services\Seo\InternalLinkResolver;
use App\Services\Taxonomy\TaxonomyResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ContentGenerator
{
    public function __construct(
        private AiManager $ai,
        private TaxonomyResolver $taxonomy,
        private KeywordEnforcer $keyword,
        private ContentSeoEnhancer $enhancer,
        private InternalLinkResolver $linkResolver,
        private TagPreparator $tags,
    ) {}

    /**
     * Generate content from raw inputs (used by the Filament page).
     */
    public function generate(string $type, string $name, string $brand, string $specs, string $profile = 'standard', string $format = 'auto'): array
    {
        $client = $this->ai->client();
        $description = trim(($brand ? $brand . ' ' : '') . $name . "\n" . $specs);

        if ($client instanceof GeminiClient) {
            $result = $client->generate($type, $description);
        } else {
            $result = $client->generateJson(
                'You are an expert camera/lens/accessory reviewer. Output valid JSON only.',
                $this->buildPrompt($type, $brand, $name, $specs, $profile, $format)
            );
        }

        // Post-process: keyword enforcement, SEO enhancement, link resolution, tag preparation
        if (!empty($result['title'])) {
            $result = $this->keyword->enforce($result, $type);
            if (!empty($result['content'])) {
                $result['content'] = $this->enhancer->enhance($result['content'], $result['title'] ?? '', $result['excerpt'] ?? '', $result['specs'] ?? []);
                $result['content'] = $this->linkResolver->resolve($result['content']);
            }
            if (!empty($result['tags'])) {
                $result['tags'] = $this->tags->prepare((array) $result['tags'], $result);
            }
        }

        // Log generation
        $this->logGeneration($type, $name, $result, 'success');

        return $result;
    }

    /**
     * Parse a natural language request into structured intent.
     * Detects type, format, title, topic, brand, name, count from freeform text.
     */
    public function parseRequest(string $request): array
    {
        $promptFn = __DIR__ . '/../../Ai/Prompts/cpa-prompts.php';
        if (!function_exists('cpa_parse_request_prompt') && file_exists($promptFn)) {
            require_once $promptFn;
        }

        $prompt = function_exists('cpa_parse_request_prompt')
            ? cpa_parse_request_prompt()
            : 'Classify this content request into JSON: type, format, title, topic, brand, name, count';

        $client = $this->ai->client();
        $result = $client->generateRaw($prompt . "\n\nRequest: " . $request);

        return array_merge([
            'type' => 'camera', 'format' => 'auto', 'title' => $request,
            'topic' => '', 'brand' => '', 'name' => '', 'count' => 5,
        ], $result ?? []);
    }

    /**
     * Generate content using format-aware prompts (for Smart Request mode).
     * Supports ranked_list, comparison, and falls back to single-review for article.
     */
    public function generateSmart(array $intent): array
    {
        $promptFn = __DIR__ . '/../../Ai/Prompts/cpa-prompts.php';
        if (!file_exists($promptFn)) throw new \RuntimeException("Prompts file not found");
        require_once $promptFn;

        $type = $intent['type'] ?? 'camera';
        $format = $intent['format'] ?? 'article';
        $count = (int)($intent['count'] ?? 5);
        $topic = $intent['topic'] ?? $intent['title'] ?? '';
        $title = $intent['title'] ?? $topic;

        $brands = $intent['brands'] ?? '';
        $models = $intent['models'] ?? '';

        $prompt = function_exists('cpa_smart_prompt')
            ? cpa_smart_prompt($type, $format, $count, $topic, $title, $brands, $models)
            : (function_exists('cpa_get_prompt') ? cpa_get_prompt($type) : '');

        $client = $this->ai->client();
        return $client->generateRaw($prompt);
    }

    /**
     * Parse raw product name strings into structured {type, brand, name} tuples.
     * Uses a lightweight AI call for classification.
     */
    public function parseNames(string $raw): array
    {
        $lines = array_filter(array_map('trim', preg_split('/[\n,]+/', $raw)));
        if (empty($lines)) return [];

        $promptFn = __DIR__ . '/../../Ai/Prompts/cpa-prompts.php';
        if (!function_exists('cpa_parse_names_prompt') && file_exists($promptFn)) {
            require_once $promptFn;
        }

        $prompt = function_exists('cpa_parse_names_prompt')
            ? cpa_parse_names_prompt()
            : 'Parse these product names into JSON: [{"type":"camera|lens|accessory","brand":"","name":""}]';

        $client = $this->ai->client();
        $result = $client->generateRaw($prompt . "\n\nProducts:\n" . implode("\n", $lines));

        return $result ?? [];
    }

    /**
     * Publish generated content as a Product record.
     */
    public function publish(string $type, array $result, string $brand = '', string $name = '', ?int $groupId = null, ?int $typeId = null, ?int $categoryId = null, ?int $tierId = null): Product
    {
        $r = $result;

        // Resolve taxonomy (use provided IDs as override, fall back to auto-resolve)
        if ($groupId === null && $typeId === null && $categoryId === null && $tierId === null) {
            [$groupId, $typeId, $categoryId, $tierId] = $this->taxonomy->resolve($type, $r);
        }

        $slug = $r['slug'] ?? (strtolower(trim(preg_replace('/[^a-z0-9]+/', '-', $r['title'] ?? $name), '-')));
        // Ensure unique slug
        $baseSlug = $slug; $counter = 1;
        while (Product::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . (++$counter);
        }

        $product = Product::create([
            'type' => $type,
            'title' => $r['title'] ?? $name,
            'slug' => $slug,
            'brand' => $r['brand'] ?? $brand,
            'content' => $r['content'] ?? '',
            'excerpt' => $r['excerpt'] ?? '',
            'subtitle' => $r['subtitle'] ?? null,
            'badge' => $r['badge'] ?? null,
            'rating' => $r['rating'] ?? null,
            'specs' => $r['specs'] ?? [],
            'thumbnail_url' => $r['thumbnail_url'] ?? null,
            'product_group_id' => $groupId,
            'product_type_id' => $typeId,
            'product_category_id' => $categoryId,
            'product_tier_id' => $tierId,
            'ai_generated_at' => now(),
            'ai_prompt_version' => '2.0.0',
        ]);

        // Auto-populate the 5 review sections of the AI deck (/overview, /explore, /BTS, /versus, /faq)
        try {
            $slashService = app(\App\Services\Ai\AiSlashModuleService::class);
            $modules = !empty($r['ai_modules']) && is_array($r['ai_modules'])
                ? array_replace_recursive($slashService->buildDynamicDefaults($product), $r['ai_modules'])
                : $slashService->buildDynamicDefaults($product);
            $product->update(['ai_modules' => $modules]);
        } catch (\Throwable) {
            // Keep publish non-blocking
        }

        // Save SEO
        if (!empty($r['focus_keyword']) || !empty($r['seo_title'])) {
            $product->seo()->create([
                'focus_keyword' => $r['focus_keyword'] ?? null,
                'title' => $r['seo_title'] ?? null,
                'description' => $r['excerpt'] ?? null,
                'seo_score' => 70,
            ]);
        }

        // Save pipeline
        $product->pipeline()->create([
            'product_id' => $product->id,
            'pipeline_stage' => 'draft_generated',
            'focus_keyword' => $r['focus_keyword'] ?? null,
            'output_format' => $r['format'] ?? 'auto',
            'prompt_profile' => $r['profile'] ?? 'standard',
        ]);

        // Post-creation: inject related links
        $this->linkResolver->injectRelatedLinks($product, $type);

        return $product;
    }

    /**
     * Build prompt for DeepSeek (non-Gemini) clients.
     */
    private function buildPrompt(string $type, string $brand, string $name, string $specs, string $profile, string $format): string
    {
        return "Create a complete {$type} review for: {$brand} {$name}\n\n"
            . "Specifications:\n{$specs}\n\n"
            . "Profile: {$profile}\nFormat: {$format}\n\n"
            . "Return JSON with: title, slug, brand, content (markdown 800+ words), excerpt (250 chars), subtitle, badge, rating (1-5), specs object, tags array.";
    }

    private function logGeneration(string $type, string $name, ?array $result, string $status, ?string $error = null): void
    {
        DB::table('ai_generation_logs')->insert([
            'type' => $type . '_review',
            'target_type' => null,
            'target_id' => null,
            'model' => $this->ai->active(),
            'prompt_tokens' => 0,
            'completion_tokens' => 0,
            'total_tokens' => 0,
            'estimated_cost' => 0,
            'status' => $status,
            'error_message' => $error,
            'request_meta' => json_encode(['product_name' => $name]),
            'duration_ms' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    // ─── Batch helpers ────────────────────────────────────────────────────

    /**
     * Estimate cost/time for generating content for multiple existing products.
     */
    public function estimateForProducts(?string $typeFilter = null, ?string $brandFilter = null, bool $skipExisting = true): array
    {
        $query = Product::query();
        if ($typeFilter) $query->where('type', $typeFilter);
        if ($brandFilter) $query->where('brand', 'LIKE', '%' . $brandFilter . '%');

        $total = $query->count();
        $toGenerate = $skipExisting
            ? (clone $query)->whereNull('content')->orWhere('content', '')->count()
            : $total;

        return [
            'total' => $total,
            'to_generate' => $toGenerate,
            'to_skip' => $total - $toGenerate,
            'estimated_cost' => round($toGenerate * 0.002, 2),
            'estimated_time_minutes' => ceil($toGenerate * 0.15),
        ];
    }

    /**
     * Generate content for existing products matching filters.
     */
    public function generateForProducts(string $typeFilter, string $brandFilter, bool $skipExisting, string $profile, string $format): array
    {
        $query = Product::query();
        if ($typeFilter) $query->where('type', $typeFilter);
        if ($brandFilter) $query->where('brand', 'LIKE', '%' . $brandFilter . '%');

        $products = $query->get();
        $results = [];

        foreach ($products as $product) {
            if ($skipExisting && !empty($product->content)) {
                $results[] = ['title' => $product->title, 'status' => 'skipped', 'reason' => 'Already has content'];
                continue;
            }

            try {
                $specs = is_array($product->specs)
                    ? implode("\n", array_map(fn($k, $v) => "$k: $v", array_keys($product->specs), $product->specs))
                    : '';

                $result = $this->generate($product->type, $product->title, $product->brand ?? '', $specs, $profile, $format);

                if (!empty($result['content'])) {
                    $product->update([
                        'content' => $result['content'] ?? $product->content,
                        'excerpt' => $result['excerpt'] ?? $product->excerpt,
                        'subtitle' => $result['subtitle'] ?? $product->subtitle,
                        'rating' => $result['rating'] ?? $product->rating,
                        'ai_generated_at' => now(),
                        'ai_prompt_version' => '2.0.0',
                    ]);
                }

                $results[] = ['title' => $product->title, 'status' => !empty($result['content']) ? 'success' : 'empty'];
            } catch (\Throwable $e) {
                $results[] = ['title' => $product->title, 'status' => 'failed', 'error' => $e->getMessage()];
            }
        }

        return $results;
    }
}
