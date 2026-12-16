<?php

namespace App\Jobs\Ai;

use App\Models\Product;
use App\Services\Content\ContentGenerator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GenerateProductContent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 300;

    public function __construct(
        public int $productId,
        public array $options = []
    ) {}

    public function handle(ContentGenerator $generator): void
    {
        $product = Product::findOrFail($this->productId);

        $specs = is_array($product->specs)
            ? implode("\n", array_map(fn($k, $v) => "$k: $v", array_keys($product->specs), $product->specs))
            : '';

        $result = $generator->generate(
            type: $product->type,
            name: $product->title,
            brand: $product->brand ?? '',
            specs: $specs,
            profile: $this->options['profile'] ?? 'standard',
            format: $this->options['format'] ?? 'auto',
        );

        if (!empty($result['title'])) {
            $generator->publish($product->type, $result, $product->brand ?? '', $product->title);

            \App\Events\Automation\TriggerEvent::dispatch('product.content_generated', [
                'product_id' => $product->id,
                'type' => $product->type,
            ]);
        }
    }
}
