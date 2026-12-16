<?php

namespace App\Filament\Pages;

use App\Models\Product;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Support\Facades\DB;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-home';
    protected static string $view = 'filament.pages.dashboard';

    public function getStats(): array
    {
        $today = now()->startOfDay();
        $week = now()->subDays(7);

        return [
            'products' => Product::count(),
            'products_today' => Product::where('created_at', '>=', $today)->count(),
            'with_content' => Product::whereNotNull('content')->where('content', '!=', '')->count(),
            'seo_missing' => Product::whereDoesntHave('seo')->count(),
            'avg_rating' => round(Product::whereNotNull('rating')->avg('rating') ?? 0, 1),
            'cameras' => Product::where('type', 'camera')->count(),
            'lenses' => Product::where('type', 'lens')->count(),
            'accessories' => Product::where('type', 'accessory')->count(),
            'ai_generations' => DB::table('ai_generation_logs')->where('created_at', '>=', $today)->count(),
            'ai_cost_today' => round(DB::table('ai_generation_logs')->where('created_at', '>=', $today)->sum('estimated_cost') ?? 0, 3),
            'ai_cost_week' => round(DB::table('ai_generation_logs')->where('created_at', '>=', $week)->sum('estimated_cost') ?? 0, 3),
            'views_today' => DB::table('page_views')->where('created_at', '>=', $today)->count(),
            'views_week' => DB::table('page_views')->where('created_at', '>=', $week)->count(),
        ];
    }

    public function getQuickActions(): array
    {
        return [
            ['label' => 'Generate Content', 'icon' => '✍️', 'url' => url('/admin/content-generator'), 'color' => '#667eea'],
            ['label' => 'SEO Studio', 'icon' => '🔍', 'url' => url('/admin/seo-studio'), 'color' => '#00ff9d'],
            ['label' => 'Automation', 'icon' => '⚡', 'url' => url('/admin/automation'), 'color' => '#f59e0b'],
            ['label' => 'Distribution', 'icon' => '📡', 'url' => url('/admin/distribution-hub'), 'color' => '#a78bfa'],
            ['label' => 'AI Settings', 'icon' => '⚙️', 'url' => url('/admin/ai-settings'), 'color' => 'rgba(255,255,255,0.5)'],
            ['label' => 'All Products', 'icon' => '📋', 'url' => url('/admin/products'), 'color' => '#3b82f6'],
        ];
    }

    public function getRecentProducts(): array
    {
        return Product::latest()->take(6)->get(['id','slug','title','type','brand','rating','created_at'])->toArray();
    }

    public function getRecentAiLogs(): array
    {
        return DB::table('ai_generation_logs')->latest()->take(6)->get()->toArray();
    }
}
