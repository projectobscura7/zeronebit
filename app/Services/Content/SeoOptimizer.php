<?php

namespace App\Services\Content;

use App\Ai\Prompts\SeoMetaPrompt;
use App\Models\Product;
use App\Services\Ai\AiManager;
use Illuminate\Support\Facades\DB;

class SeoOptimizer
{
    public function __construct(private AiManager $ai) {}

    public function optimize(Product $product): array
    {
        $prompt = new SeoMetaPrompt();
        $startTime = microtime(true);

        try {
            $result = $this->ai->client()->generateJson(
                $prompt->systemPrompt(),
                $prompt->userPrompt(['name' => $product->title, 'brand' => $product->brand, 'type' => $product->type]),
                $prompt->jsonSchema()
            );

            $duration = round((microtime(true) - $startTime) * 1000);

            $product->seo()->updateOrCreate(['product_id' => $product->id], [
                'focus_keyword' => $result['focus_keyword'] ?? null,
                'title' => $result['title'] ?? null,
                'description' => $result['description'] ?? null,
                'seo_score' => 70,
            ]);

            DB::table('ai_generation_logs')->insert([
                'type' => 'seo_meta',
                'target_type' => 'App\Models\Product',
                'target_id' => $product->id,
                'model' => $this->ai->active(),
                'status' => 'success',
                'duration_ms' => $duration,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $result;
        } catch (\Throwable $e) {
            return ['error' => $e->getMessage()];
        }
    }

    public function generate(Product $product): array
    {
        return $this->optimize($product);
    }
}
