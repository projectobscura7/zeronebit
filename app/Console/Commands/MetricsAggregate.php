<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\Seo\SeoScorer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MetricsAggregate extends Command
{
    protected $signature = 'metrics:aggregate {--days=1}';
    protected $description = 'Aggregate page views into product counts and recalculate SEO scores';

    public function handle(): int
    {
        $days = (int) $this->option('days');

        // Recalculate SEO scores
        $this->info('Recalculating SEO scores...');
        $scorer = app(SeoScorer::class);
        $count = 0;
        foreach (Product::cursor() as $product) {
            $scorer->recalculate($product);
            $count++;
        }
        $this->info("Updated {$count} SEO scores.");

        // Clean old page views (keep last 90 days)
        $deleted = DB::table('page_views')->where('created_at', '<', now()->subDays(90))->delete();
        $this->info("Cleaned {$deleted} old page views.");

        $this->info('Metrics aggregation complete.');
        return Command::SUCCESS;
    }
}
