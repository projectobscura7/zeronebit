<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class AdminStats extends BaseWidget
{
    protected function getStats(): array
    {
        $today = now()->startOfDay();
        $weekAgo = now()->subDays(7)->startOfDay();

        $totalProducts = Product::count();
        $totalViews = DB::table('page_views')->count();
        $todayViews = DB::table('page_views')->where('created_at', '>=', $today)->count();
        $weekViews = DB::table('page_views')->where('created_at', '>=', $weekAgo)->count();
        $totalClicks = DB::table('affiliate_clicks')->count();
        $todayClicks = DB::table('affiliate_clicks')->where('created_at', '>=', $today)->count();
        $ctr = $weekViews > 0 ? round(($totalClicks / max($weekViews, 1)) * 100, 1) : 0;
        $avgRating = round(Product::whereNotNull('rating')->avg('rating') ?? 0, 1);
        $seoMissing = Product::whereDoesntHave('seo')->count();
        $seoLowScore = Product::whereHas('seo', fn($q) => $q->where('seo_score', '<', 50))->count();

        $estRevenue = DB::table('affiliate_clicks')->where('created_at', '>=', $weekAgo)->count() * 0.05 * 30; // rough estimate: 5% conversion, $30 avg commission

        return [
            Stat::make('Products', $totalProducts)
                ->description("{$seoMissing} missing SEO, {$seoLowScore} low score")
                ->icon('heroicon-o-squares-2x2')
                ->color('gray'),

            Stat::make('Page Views Today', number_format($todayViews))
                ->description($weekViews . ' this week')
                ->icon('heroicon-o-eye')
                ->color('info'),

            Stat::make('Affiliate Clicks', number_format($todayClicks))
                ->description("CTR {$ctr}% | Est. \$" . number_format($estRevenue) . ' revenue')
                ->icon('heroicon-o-cursor-arrow-rays')
                ->color('success'),

            Stat::make('Avg Rating', number_format($avgRating, 1))
                ->description('Across all products')
                ->icon('heroicon-o-star')
                ->color('warning'),

            Stat::make('AI Cost Today', '$' . number_format(
                DB::table('ai_generation_logs')->where('created_at', '>=', $today)->sum('estimated_cost') ?? 0, 2
            ))
                ->description('DeepSeek API usage')
                ->icon('heroicon-o-cpu-chip')
                ->color('danger'),
        ];
    }
}
