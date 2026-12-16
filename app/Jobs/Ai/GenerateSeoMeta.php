<?php

namespace App\Jobs\Ai;

use App\Models\Product;
use App\Services\Content\SeoOptimizer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GenerateSeoMeta implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;

    public function __construct(public int $productId) {}

    public function handle(SeoOptimizer $optimizer): void
    {
        $product = Product::findOrFail($this->productId);
        $optimizer->optimize($product);
    }
}

