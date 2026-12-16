<?php

namespace App\Services\Analytics;

use Illuminate\Support\Facades\DB;

class RevenueEstimator
{
    private float $avgConversionRate = 0.05;  // 5% estimated conversion
    private float $avgCommission = 30.00;      // $30 avg commission per sale

    public function estimate(string $period = 'week'): array
    {
        $since = match($period) {
            'today' => now()->startOfDay(),
            'week' => now()->subDays(7)->startOfDay(),
            'month' => now()->subDays(30)->startOfDay(),
            default => now()->subDays(7)->startOfDay(),
        };

        $clicks = DB::table('affiliate_clicks')->where('created_at', '>=', $since)->count();
        $views = DB::table('page_views')->where('created_at', '>=', $since)->count();
        $uniqueSessions = DB::table('page_views')->where('created_at', '>=', $since)->distinct('session_id')->count('session_id');

        $estConversions = round($clicks * $this->avgConversionRate);
        $estRevenue = round($estConversions * $this->avgCommission, 2);
        $ctr = $views > 0 ? round(($clicks / $views) * 100, 2) : 0;

        // Top products by clicks
        $topProducts = DB::table('affiliate_clicks')
            ->join('products', 'products.id', '=', 'affiliate_clicks.product_id')
            ->where('affiliate_clicks.created_at', '>=', $since)
            ->selectRaw('products.title, products.type, COUNT(*) as clicks')
            ->groupBy('products.id', 'products.title', 'products.type')
            ->orderByDesc('clicks')
            ->take(10)
            ->get();

        // Products with high views but low clicks (CTR optimization needed)
        $lowCtr = DB::table('products')
            ->where('view_count', '>', 50)
            ->where(function($q) {
                $q->where('click_count', 0)->orWhereRaw('click_count / GREATEST(view_count, 1) < 0.02');
            })
            ->orderByDesc('view_count')
            ->take(5)
            ->get(['id', 'title', 'view_count', 'click_count']);

        return compact('clicks', 'views', 'uniqueSessions', 'estConversions', 'estRevenue', 'ctr', 'topProducts', 'lowCtr');
    }
}
