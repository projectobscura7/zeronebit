<?php

namespace App\Filament\Pages;

use App\Models\Product;
use App\Services\Ai\AgentClient;
use App\Services\Ai\GeminiClient;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

class AiStudio extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-cpu-chip';
    protected static ?string $navigationGroup = 'AI Studio';
    protected static ?int $navigationSort = 1;
    protected static ?string $title = 'AI Studio';
    protected ?string $heading = '';
    protected static string $view = 'filament.pages.ai-studio';

    public array $stats = [];
    public array $pipelineData = [];
    public array $recentLogs = [];
    public bool $apiConnected = false;
    public bool $agentConnected = false;
    public ?string $aiReport = null;
    public ?string $reportDate = null;
    public array $revenueData = [];
    public array $mediaStats = [];

    public function mount()
    {
        $this->loadStats();
        $this->loadPipelineData();
        $this->loadRecentLogs();
        $this->checkApiConnection();
        $this->checkAgentConnection();
        $this->loadRevenueData();
        $this->loadAiReport();
        $this->loadMediaStats();
    }

    private function loadStats(): void
    {
        $today = now()->startOfDay();
        $this->stats = [
            'total_products' => Product::count(),
            'with_content' => Product::whereNotNull('content')->count(),
            'avg_rating' => round(Product::whereNotNull('rating')->avg('rating') ?? 0, 1),
            'today_generations' => DB::table('ai_generation_logs')->whereDate('created_at', $today)->count(),
            'total_cost' => round(DB::table('ai_generation_logs')->sum('estimated_cost'), 4),
        ];
    }

    private function checkAgentConnection(): void
    {
        $this->agentConnected = app(AgentClient::class)->isHealthy();
    }

    private function loadMediaStats(): void
    {
        $this->mediaStats = [
            'images' => DB::table('media')->count(),
            'videos_queued' => DB::table('video_jobs')->where('status', '!=', 'ready')->count(),
            'videos_ready' => DB::table('video_jobs')->where('status', 'ready')->count(),
            'posts_scheduled' => DB::table('social_posts')->where('status', 'scheduled')->count(),
            'posts_published' => DB::table('social_posts')->where('status', 'published')->count(),
        ];
    }

    private function loadPipelineData(): void
    {
        $this->pipelineData = DB::table('product_pipeline')
            ->select('pipeline_stage', DB::raw('count(*) as count'))
            ->groupBy('pipeline_stage')
            ->pluck('count', 'pipeline_stage')
            ->toArray();
    }

    private function loadRecentLogs(): void
    {
        $this->recentLogs = DB::table('ai_generation_logs')
            ->latest('created_at')
            ->take(10)
            ->get()
            ->toArray();
    }

    private function checkApiConnection(): void
    {
        try {
            $this->apiConnected = (new GeminiClient)->ping();
        } catch (\Throwable) {
            $this->apiConnected = false;
        }
    }

    private function loadRevenueData(): void
    {
        $this->revenueData = app(\App\Services\Analytics\RevenueEstimator::class)->estimate('week');
    }

    private function loadAiReport(): void
    {
        $this->aiReport = cache('ai_weekly_report');
        $this->reportDate = cache('ai_weekly_report_date');
    }
}
