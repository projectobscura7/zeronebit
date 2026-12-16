<?php

namespace App\Filament\Pages;

use App\Services\Seo\ContentGapAnalyzer as GapService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class ContentGapAnalyzer extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-magnifying-glass-circle';
    protected static ?string $navigationGroup = 'SEO Lab';
    protected static ?int $navigationSort = 2;
    protected static ?string $title = 'Content Gaps';
    protected ?string $heading = '';
    protected static string $view = 'filament.pages.content-gap-analyzer';

    public static function getNavigationBadge(): ?string
    {
        $count = \App\Models\Product::whereDoesntHave('seo')->orWhereHas('seo',fn($q)=>$q->whereNull('focus_keyword'))->count();
        return $count > 0 ? (string) $count : null;
    }
    public static function getNavigationBadgeColor(): ?string { return 'warning'; }

    public ?array $gapResult = null;
    public ?array $briefs = null;
    public ?array $drafts = null;
    public bool $loading = false;
    public string $gapTypeFilter = '';
    public array $selectedGapIndexes = [];

    public function setGapTypeFilter(string $type): void
    {
        $this->gapTypeFilter = $this->gapTypeFilter === $type ? '' : $type;
    }

    public function toggleGapSelection(int $index): void
    {
        if (in_array($index, $this->selectedGapIndexes)) {
            $this->selectedGapIndexes = array_values(array_diff($this->selectedGapIndexes, [$index]));
        } else {
            $this->selectedGapIndexes[] = $index;
        }
    }

    public function analyze(): void
    {
        $this->loading = true;
        $this->gapResult = null;
        $this->briefs = null;
        $this->drafts = null;
        $this->selectedGapIndexes = [];

        try {
            $this->gapResult = app(GapService::class)->analyzeGaps(140);
            Notification::make()->title('Analysis complete!')
                ->body(count($this->gapResult['gap_ideas'] ?? []) . ' gap ideas found')
                ->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Analysis failed')->body($e->getMessage())->danger()->send();
        }

        $this->loading = false;
    }

    public function generateBriefs(): void
    {
        $gaps = $this->gapResult['gap_ideas'] ?? [];
        if (empty($gaps)) return;

        // Filter by type if set
        if ($this->gapTypeFilter) {
            $gaps = array_filter($gaps, fn($g) => ($g['type'] ?? '') === $this->gapTypeFilter);
        }

        // Filter by selection if any selected
        if (!empty($this->selectedGapIndexes)) {
            $gaps = array_intersect_key($gaps, array_flip($this->selectedGapIndexes));
        }

        $this->loading = true;
        try {
            $this->briefs = app(GapService::class)->generateBulkBriefs(array_values($gaps));
            Notification::make()->title('Briefs generated!')
                ->body(count($this->briefs['briefs'] ?? []) . ' content briefs created')
                ->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Brief generation failed')->body($e->getMessage())->danger()->send();
        }
        $this->loading = false;
    }

    public function createDrafts(): void
    {
        $briefs = $this->briefs['briefs'] ?? [];
        if (empty($briefs)) return;

        try {
            $this->drafts = app(GapService::class)->createGapDrafts($briefs);
            Notification::make()->title('Drafts created!')
                ->body(count($this->drafts) . ' products added')
                ->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Draft creation failed')->body($e->getMessage())->danger()->send();
        }
    }
}
