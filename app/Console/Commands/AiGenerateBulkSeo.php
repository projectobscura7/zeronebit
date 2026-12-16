<?php

namespace App\Console\Commands;

use App\Jobs\Ai\GenerateSeoMeta;
use App\Models\Product;
use Illuminate\Console\Command;

class AiGenerateBulkSeo extends Command
{
    protected $signature = 'ai:generate-seo {--limit=10} {--type=}';
    protected $description = 'Bulk generate SEO metadata for products without it';

    public function handle(): int
    {
        $query = Product::whereDoesntHave('seo');
        if ($type = $this->option('type')) {
            $query->where('type', $type);
        }
        $products = $query->take((int) $this->option('limit'))->get();

        if ($products->isEmpty()) {
            $this->info('All products already have SEO data.');
            return Command::SUCCESS;
        }

        $this->info("Dispatching SEO generation for {$products->count()} products...");
        foreach ($products as $product) {
            GenerateSeoMeta::dispatch($product->id);
            $this->line("  - {$product->title}");
        }

        $this->info('Done! Jobs dispatched to queue.');
        return Command::SUCCESS;
    }
}
