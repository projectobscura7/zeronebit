<?php

namespace App\Jobs\Ai;

use App\Models\Product;
use App\Services\Content\ContentGenerator;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class BulkGenerateContent implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 180;

    public function __construct(
        public int $productId,
        public string $profile = 'standard',
        public string $format = 'auto',
    ) {}

    public function handle(ContentGenerator $generator): void
    {
        if ($this->batch()?->cancelled()) return;

        $product = Product::findOrFail($this->productId);

        // Skip if already has content
        if (!empty($product->content)) return;

        try {
            $result = $generator->generate(
                $product->type,
                $product->title,
                $product->brand ?? '',
                is_array($product->specs) ? $this->flattenSpecs($product->specs) : '',
                $this->profile,
                $this->format
            );

            $product->update([
                'content' => $result['content'] ?? $product->content,
                'excerpt' => $result['excerpt'] ?? $product->excerpt,
                'ai_generated_at' => now(),
                'ai_prompt_version' => '2.0.0',
            ]);

            \App\Events\Automation\TriggerEvent::dispatch('product.content_generated', [
                'product_id' => $product->id,
                'type' => $product->type,
            ]);
        } catch (\Throwable $e) {
            Log::error('Bulk generate failed for product', [
                'product_id' => $this->productId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    private function flattenSpecs(array $specs): string
    {
        $lines = [];
        foreach ($specs as $key => $value) {
            if (is_scalar($value)) {
                $lines[] = "$key: $value";
            }
        }
        return implode("\n", $lines);
    }
}
