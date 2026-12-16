<?php

namespace App\Filament\Pages;

use App\Models\Product;
use App\Services\Seo\ContentRefreshService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class ContentRefresh extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-arrow-path';
    protected static ?string $navigationGroup = 'SEO Lab';
    protected static ?int $navigationSort = 3;
    protected static ?string $title = 'Content Refresh';
    protected ?string $heading = '';
    protected static string $view = 'filament.pages.content-refresh';

    public static function getNavigationBadge(): ?string
    {
        $count = Product::where('updated_at', '<', now()->subMonths(6))->count();
        return $count > 0 ? (string) $count : null;
    }
    public static function getNavigationBadgeColor(): ?string { return 'warning'; }

    public array $candidates = [];
    public ?array $selectedBrief = null;
    public ?int $selectedProductId = null;
    public int $monthsThreshold = 6;
    public bool $loading = false;
    public string $refreshTypeFilter = '';
    public array $refreshLog = [];

    public function mount(): void { $this->loadCandidates(); }
    public function updatedMonthsThreshold(): void { $this->loadCandidates(); }

    public function setRefreshTypeFilter(string $type): void
    {
        $this->refreshTypeFilter = $this->refreshTypeFilter === $type ? '' : $type;
    }

    public function loadCandidates(): void
    {
        $this->candidates = app(ContentRefreshService::class)->getRefreshCandidates($this->monthsThreshold, 30);
    }

    public function generateBrief(int $productId): void
    {
        $this->loading = true;
        $this->selectedProductId = $productId;
        $this->selectedBrief = null;
        $this->refreshLog = [];

        $this->streamLog('Loading product data...', 'info');
        try {
            $product = Product::findOrFail($productId);
            $this->streamLog("Product: {$product->title} ({$product->type})", 'info');
            $this->streamLog('Sending to AI for refresh analysis...', 'info');

            $brief = app(ContentRefreshService::class)->generateRefreshBrief($product);
            $this->selectedBrief = $brief;
            $this->streamLog('Brief generated successfully!', 'success');
            Notification::make()->title('Refresh brief generated!')->success()->send();
        } catch (\Throwable $e) {
            $this->streamLog('Failed: ' . $e->getMessage(), 'error');
            Notification::make()->title('Brief failed')->body($e->getMessage())->danger()->send();
        }
        $this->loading = false;
    }

    public function queueBrief(int $productId): void
    {
        if (!$this->selectedBrief || $productId !== $this->selectedProductId) return;
        try {
            $product = Product::findOrFail($productId);
            app(ContentRefreshService::class)->queueRefreshBrief($product, $this->selectedBrief);
            $this->selectedBrief = null;
            $this->selectedProductId = null;
            $this->refreshLog = [];
            $this->loadCandidates();
            Notification::make()->title('Brief queued for refresh!')->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Queue failed')->body($e->getMessage())->danger()->send();
        }
    }

    public function getFilteredCandidatesProperty(): array
    {
        if (!$this->refreshTypeFilter) return $this->candidates;
        return array_filter($this->candidates, fn($c) => ($c['type'] ?? '') === $this->refreshTypeFilter);
    }

    private function streamLog(string $msg, string $type = 'info'): void
    {
        $this->refreshLog[] = ['msg' => $msg, 'type' => $type];
    }
}
