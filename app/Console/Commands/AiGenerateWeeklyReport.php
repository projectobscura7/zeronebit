<?php

namespace App\Console\Commands;

use App\Services\Ai\DeepSeekClient;
use App\Services\Analytics\RevenueEstimator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AiGenerateWeeklyReport extends Command
{
    protected $signature = 'ai:weekly-report';
    protected $description = 'Generate AI-powered weekly analytics report';

    public function handle(DeepSeekClient $ai, RevenueEstimator $revenue): int
    {
        $this->info('Generating weekly analytics report...');

        $weekAgo = now()->subDays(7);
        $metrics = $revenue->estimate('week');

        $totalProducts = DB::table('products')->count();
        $newProducts = DB::table('products')->where('created_at', '>=', $weekAgo)->count();
        $avgSeoScore = round(DB::table('product_seo')->avg('seo_score') ?? 0, 1);
        $aiCost = round(DB::table('ai_generation_logs')->where('created_at', '>=', $weekAgo)->sum('estimated_cost'), 4);

        $prompt = <<<PROMPT
Generate a professional weekly analytics report for a camera review website. Use these metrics:

- Total Products: {$totalProducts} ({$newProducts} new this week)
- Page Views: {$metrics['views']}
- Unique Visitors: {$metrics['uniqueSessions']}
- Affiliate Clicks: {$metrics['clicks']}
- CTR: {$metrics['ctr']}%
- Estimated Revenue: \${$metrics['estRevenue']}
- Avg SEO Score: {$avgSeoScore}/100
- AI Cost: \${$aiCost}

Top Products by Clicks:
{$metrics['topProducts']->take(5)->map(fn($p) => "- {$p->title} ({$p->clicks} clicks)")->join("\n")}

Write a concise executive summary (150-200 words) with:
1. Key highlights this week
2. One area needing attention
3. One actionable recommendation
PROMPT;

        try {
            $report = $ai->generate(
                'You are a professional analytics reporter. Write concise, actionable business insights.',
                $prompt,
                ['max_tokens' => 500]
            );

            $this->info('AI Report generated:');
            $this->newLine();
            $this->line($report);
            $this->newLine();

            // Store in cache for dashboard
            cache()->put('ai_weekly_report', $report, now()->addDays(7));
            cache()->put('ai_weekly_report_date', now()->toDateTimeString(), now()->addDays(7));
            cache()->put('weekly_metrics', $metrics, now()->addDays(7));

            $this->info('Report cached for dashboard display.');
            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $this->error('Failed: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
