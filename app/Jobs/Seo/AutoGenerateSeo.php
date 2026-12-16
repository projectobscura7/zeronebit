<?php

namespace App\Jobs\Seo;

use App\Models\Product;
use App\Services\Seo\AiMetaGenerator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class AutoGenerateSeo implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;
    public $timeout = 60;

    public function __construct(public int $productId) {}

    public function handle(AiMetaGenerator $generator): void
    {
        $product = Product::find($this->productId);
        if (!$product) return;

        // Skip if already has SEO
        if ($product->seo && !empty($product->seo->focus_keyword)) return;

        $meta = $generator->generate($product);
        if (!empty($meta['focus_keyword'])) {
            $generator->apply($product, $meta);
        }
    }
}
