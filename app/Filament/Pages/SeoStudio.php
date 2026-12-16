<?php

namespace App\Filament\Pages;

use App\Models\Product;
use App\Models\ProductSeo;
use App\Services\Seo\AiContentOptimizer;
use App\Services\Seo\AiMetaGenerator;
use App\Services\Seo\AiOverviewOptimizer;
use App\Services\Seo\SeoScorer;
use Filament\Notifications\Actions\Action as NotificationAction;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

class SeoStudio extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-beaker';
    protected static ?string $navigationGroup = 'SEO Lab';
    protected static ?int $navigationSort = 1;
    protected static ?string $title = 'SEO Studio';
    protected ?string $heading = '';
    protected static string $view = 'filament.pages.seo-studio';

    // ─── Properties ──────────────────────────────────────────────────────

    public string $activeTab = 'audit';
    public bool $loading = false;

    // Audit tab
    public string $auditSearch = '';
    public string $auditTypeFilter = '';
    public ?int $selectedProductId = null;
    public array $selectedAuditIds = [];
    public ?array $auditData = null;
    public ?array $metaResult = null;
    public ?array $overviewResult = null;
    public bool $batchAuditMode = false;

    // Manual SEO editing
    public string $editKeyword = '';
    public string $editTitle = '';
    public string $editDescription = '';

    // Content optimization
    public ?array $optimizedContent = null;

    // Inline editing
    public bool $showEditModal = false;
    public ?int $editingProductId = null;
    public string $editingTitle = '';
    public string $editingExcerpt = '';
    public string $editingContent = '';
    public string $editingBrand = '';
    public string $editingSubtitle = '';
    public string $editingBadge = '';
    public $editingRating = null;
    public string $editingType = '';
    public string $editingAmazonLink = '';
    public string $editingSpecs = '';
    // SEO
    public string $editingSeoKeyword = '';
    public string $editingSeoTitle = '';
    public string $editingSeoDescription = '';
    // Taxonomy
    public ?int $editingGroupId = null;
    public ?int $editingTypeId = null;
    public ?int $editingCategoryId = null;
    public ?int $editingTierId = null;

    // Bulk tab
    public array $seoStats = [];
    public array $scoreDistribution = [];
    public $productsNeedingSeo;
    public array $quickWins = [];
    public bool $bulkProgress = false;
    public int $bulkDone = 0;
    public int $bulkTotal = 0;
    public string $bulkTypeFilter = '';
    public string $bulkSort = 'score_asc';
    public array $bulkSelectedIds = [];
    public string $bulkScoreFilter = '';
    public string $scoresTypeFilter = '';
    public ?string $scoresBandFilter = null; // e.g. '80-99'

    public function setBulkTypeFilter(string $type): void
    {
        $this->bulkTypeFilter = $this->bulkTypeFilter === $type ? '' : $type;
        $this->loadBulkStats();
    }

    public function setBulkSort(string $sort): void
    {
        $this->bulkSort = $sort;
        $this->loadBulkStats();
    }

    public function toggleBulkSelect(int $id): void
    {
        if (in_array($id, $this->bulkSelectedIds)) {
            $this->bulkSelectedIds = array_values(array_diff($this->bulkSelectedIds, [$id]));
        } else {
            $this->bulkSelectedIds[] = $id;
        }
    }

    public function selectAllBulk(): void
    {
        $this->bulkSelectedIds = $this->productsNeedingSeo->pluck('id')->toArray();
    }

    public function clearBulkSelection(): void
    {
        $this->bulkSelectedIds = [];
    }

    public function setBulkScoreFilter(string $filter): void
    {
        $this->bulkScoreFilter = $this->bulkScoreFilter === $filter ? '' : $filter;
        $this->loadBulkStats();
    }

    public function setScoresTypeFilter(string $type): void
    {
        $this->scoresTypeFilter = $this->scoresTypeFilter === $type ? '' : $type;
    }

    public function setScoresBandFilter(string $band): void
    {
        $this->scoresBandFilter = $this->scoresBandFilter === $band ? null : $band;
    }

    public function getFilteredScoreProductsProperty(): array
    {
        $q = Product::with('seo')->whereHas('seo');
        if ($this->scoresTypeFilter) $q->where('type', $this->scoresTypeFilter);
        if ($this->scoresBandFilter) {
            [$min, $max] = explode('-', $this->scoresBandFilter);
            $q->whereHas('seo', fn($sq) => $sq->whereBetween('seo_score', [(int)$min, (int)$max]));
        }
        return $q->orderByDesc('updated_at')->take(20)->get()->toArray();
    }

    // ─── Lifecycle ──────────────────────────────────────────────────────

    public function mount(): void
    {
        $this->loadBulkStats();
    }

    // ─── Tabs ───────────────────────────────────────────────────────────

    public function setTab(string $tab): void { $this->activeTab = $tab; }

    // ─── Audit Tab ──────────────────────────────────────────────────────

    public function updatedAuditSearch(): void { /* reactive */ }

    public function setAuditTypeFilter(string $type): void
    {
        $this->auditTypeFilter = $this->auditTypeFilter === $type ? '' : $type;
    }

    public function toggleAuditSelection(int $id): void
    {
        if (in_array($id, $this->selectedAuditIds)) {
            $this->selectedAuditIds = array_values(array_diff($this->selectedAuditIds, [$id]));
        } else {
            $this->selectedAuditIds[] = $id;
        }
    }

    public function toggleBatchAuditMode(): void
    {
        $this->batchAuditMode = !$this->batchAuditMode;
        $this->selectedAuditIds = [];
    }

    public function getAuditProductsProperty(): array
    {
        $q = Product::select('id', 'type', 'title', 'brand')->with('seo');
        if ($this->auditTypeFilter) $q->where('type', $this->auditTypeFilter);
        if ($this->auditSearch) {
            $s = $this->auditSearch;
            $q->where(function($q) use ($s) { $q->where('title','LIKE',"%{$s}%")->orWhere('brand','LIKE',"%{$s}%"); });
        }
        return $q->orderByDesc('updated_at')->limit(100)->get()->toArray();
    }

    public function selectProduct(int $id): void
    {
        $this->selectedProductId = $id;
        $this->runAudit();
    }

    public function generateBatchAuditSeo(): void
    {
        if (empty($this->selectedAuditIds)) {
            Notification::make()->title('Select products first')->warning()->send();
            return;
        }

        $this->loading = true;
        $count = 0;
        set_time_limit(count($this->selectedAuditIds) * 15);

        foreach ($this->selectedAuditIds as $id) {
            try {
                $product = Product::find($id);
                if (!$product) continue;
                $meta = app(AiMetaGenerator::class)->generate($product);
                if (!empty($meta['focus_keyword'])) {
                    app(AiMetaGenerator::class)->apply($product, $meta);
                    $count++;
                }
            } catch (\Throwable $e) {}
        }

        $this->selectedAuditIds = [];
        $this->loading = false;
        Notification::make()
            ->title("Batch SEO: {$count} products updated")
            ->success()->send();
    }

    public function runAudit(): void
    {
        if (!$this->selectedProductId) return;
        $product = Product::find($this->selectedProductId);
        if (!$product) return;
        $this->auditData = app(SeoScorer::class)->buildPostAudit($product);

        // Load current SEO data for manual editing
        $seo = $product->seo;
        $this->editKeyword = $seo->focus_keyword ?? '';
        $this->editTitle = $seo->title ?? '';
        $this->editDescription = $seo->description ?? '';
    }

    public function saveManualSeo(): void
    {
        if (!$this->selectedProductId) return;

        $product = Product::findOrFail($this->selectedProductId);
        $seo = $product->seo;

        $data = [
            'focus_keyword' => trim($this->editKeyword),
            'title' => trim($this->editTitle),
            'description' => trim($this->editDescription),
        ];

        if ($seo) {
            $seo->update($data);
        } else {
            $product->seo()->create($data + ['seo_score' => 50]);
        }

        $this->runAudit();
        Notification::make()->title('SEO data saved manually')->success()->send();
    }

    public function optimizeContent(): void
    {
        if (!$this->selectedProductId) return;
        $this->loading = true;
        $this->optimizedContent = null;

        try {
            $product = Product::findOrFail($this->selectedProductId);
            $scorer = app(SeoScorer::class);
            $suggestions = $scorer->suggestions($product);
            $this->optimizedContent = app(AiContentOptimizer::class)->optimize($product, $suggestions);
            Notification::make()
                ->title('Content optimized!')
                ->body('Review changes below before applying')
                ->actions([NotificationAction::make('view')->label('View Product')->icon('heroicon-o-arrow-top-right-on-square')->url($product->url())->openUrlInNewTab()])
                ->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Optimization failed')->body($e->getMessage())->danger()->send();
        }

        $this->loading = false;
    }

    public function applyOptimizedContent(): void
    {
        if (!$this->selectedProductId || !$this->optimizedContent) return;

        try {
            $product = Product::findOrFail($this->selectedProductId);
            app(AiContentOptimizer::class)->apply($product, $this->optimizedContent);
            $this->optimizedContent = null;
            $this->runAudit();
            Notification::make()->title('Content updated!')->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Apply failed')->body($e->getMessage())->danger()->send();
        }
    }

    public function updatedEditingGroupId(): void
    {
        $this->editingTypeId = null;
        $this->editingCategoryId = null;
        $this->editingTierId = null;
    }

    public function getEditTypeOptionsProperty(): array
    {
        return \App\Models\ProductType::when($this->editingGroupId, fn($q)=>$q->where('product_group_id', $this->editingGroupId))
            ->orderBy('name')->get()->toArray();
    }

    public function getEditCategoryOptionsProperty(): array
    {
        return \App\Models\ProductCategory::when($this->editingGroupId, fn($q)=>$q->where('product_group_id', $this->editingGroupId))
            ->orderBy('name')->get()->toArray();
    }

    public function getEditTierOptionsProperty(): array
    {
        return \App\Models\ProductTier::when($this->editingGroupId, fn($q)=>$q->where('product_group_id', $this->editingGroupId))
            ->orderBy('name')->get()->toArray();
    }

    public function openEditModal(int $id): void
    {
        $product = Product::with('seo')->find($id);
        if (!$product) return;

        $this->editingProductId = $id;
        $this->editingTitle = $product->title ?? '';
        $this->editingExcerpt = $product->excerpt ?? '';
        $this->editingContent = $product->content ?? '';
        $this->editingBrand = $product->brand ?? '';
        $this->editingSubtitle = $product->subtitle ?? '';
        $this->editingBadge = $product->badge ?? '';
        $this->editingRating = $product->rating;
        $this->editingType = $product->type ?? '';
        $this->editingAmazonLink = $product->amazon_link ?? '';
        $this->editingSpecs = is_array($product->specs) ? json_encode($product->specs, JSON_PRETTY_PRINT) : ($product->specs ?? '');

        // SEO
        $seo = $product->seo;
        $this->editingSeoKeyword = $seo->focus_keyword ?? '';
        $this->editingSeoTitle = $seo->title ?? '';
        $this->editingSeoDescription = $seo->description ?? '';

        // Taxonomy
        $this->editingGroupId = $product->product_group_id;
        $this->editingTypeId = $product->product_type_id;
        $this->editingCategoryId = $product->product_category_id;
        $this->editingTierId = $product->product_tier_id;

        $this->showEditModal = true;
    }

    public function closeEditModal(): void
    {
        $this->showEditModal = false;
        $this->editingProductId = null;
    }

    public function saveEditedProduct(): void
    {
        if (!$this->editingProductId) return;

        $product = Product::findOrFail($this->editingProductId);

        $specs = trim($this->editingSpecs);
        $specsArray = '';
        if ($specs && ($specs[0] ?? '') === '{') {
            $decoded = json_decode($specs, true);
            $specsArray = is_array($decoded) ? $decoded : $specs;
        } else {
            $specsArray = $specs;
        }

        $product->update([
            'title' => trim($this->editingTitle),
            'excerpt' => trim($this->editingExcerpt),
            'content' => trim($this->editingContent),
            'brand' => trim($this->editingBrand),
            'subtitle' => trim($this->editingSubtitle),
            'badge' => trim($this->editingBadge),
            'rating' => $this->editingRating ? (float) $this->editingRating : null,
            'type' => trim($this->editingType),
            'amazon_link' => trim($this->editingAmazonLink),
            'specs' => $specsArray,
            'product_group_id' => $this->editingGroupId,
            'product_type_id' => $this->editingTypeId,
            'product_category_id' => $this->editingCategoryId,
            'product_tier_id' => $this->editingTierId,
        ]);

        // Save SEO
        $seo = $product->seo;
        $seoData = [
            'focus_keyword' => trim($this->editingSeoKeyword),
            'title' => trim($this->editingSeoTitle),
            'description' => trim($this->editingSeoDescription),
        ];
        if ($seo) {
            $seo->update($seoData);
        } elseif (!empty(array_filter($seoData))) {
            $product->seo()->create($seoData + ['seo_score' => 50]);
        }

        $this->showEditModal = false;
        $this->editingProductId = null;

        if ($this->activeTab === 'audit' && $this->selectedProductId === $product->id) {
            $this->runAudit();
        }
        if ($this->activeTab === 'bulk') {
            $this->loadBulkStats();
        }

        Notification::make()->title('Product updated!')->success()->send();
    }

    public function bulkOptimizeContent(): void
    {
        $products = $this->productsNeedingSeo;
        if (!empty($this->bulkSelectedIds)) {
            $products = $products->filter(fn($p) => in_array($p->id, $this->bulkSelectedIds));
        }
        if ($products->isEmpty()) {
            Notification::make()->title('No products to optimize')->warning()->send();
            return;
        }

        $this->loading = true;
        $count = 0;
        set_time_limit(count($products) * 20);

        foreach ($products as $product) {
            try {
                $scorer = app(SeoScorer::class);
                $suggestions = $scorer->suggestions($product);
                $optimized = app(AiContentOptimizer::class)->optimize($product, $suggestions);
                if (!empty($optimized['content'])) {
                    app(AiContentOptimizer::class)->apply($product, $optimized);
                    $count++;
                }
            } catch (\Throwable $e) {}
        }

        $this->loading = false;
        $this->loadBulkStats();
        Notification::make()
            ->title("Content optimized: {$count} products updated")
            ->success()->send();
    }

    public function bulkGenerateSeo(): void
    {
        $this->generateBulkSeo();
    }

    public function generateMeta(): void
    {
        if (!$this->selectedProductId) return;
        $this->loading = true;
        try {
            $product = Product::findOrFail($this->selectedProductId);
            $this->metaResult = app(AiMetaGenerator::class)->generate($product);
            Notification::make()->title('SEO meta generated!')->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Generation failed')->body($e->getMessage())->danger()->send();
        }
        $this->loading = false;
    }

    public function applyMeta(): void
    {
        if (!$this->selectedProductId || !$this->metaResult) return;
        try {
            $product = Product::findOrFail($this->selectedProductId);
            app(AiMetaGenerator::class)->apply($product, $this->metaResult);
            $this->runAudit();
            Notification::make()->title('SEO meta applied!')->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Apply failed')->body($e->getMessage())->danger()->send();
        }
    }

    public function generateOverview(): void
    {
        if (!$this->selectedProductId) return;
        $this->loading = true;
        try {
            $product = Product::findOrFail($this->selectedProductId);
            $this->overviewResult = app(AiOverviewOptimizer::class)->generate($product);
            Notification::make()->title('AI Overview generated!')->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Overview failed')->body($e->getMessage())->danger()->send();
        }
        $this->loading = false;
    }

    public function applyOverview(): void
    {
        if (!$this->selectedProductId || !$this->overviewResult) return;
        try {
            $product = Product::findOrFail($this->selectedProductId);
            app(AiOverviewOptimizer::class)->apply($product, $this->overviewResult);
            Notification::make()->title('AI Overview applied!')->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Apply failed')->body($e->getMessage())->danger()->send();
        }
    }

    // ─── Bulk Tab ──────────────────────────────────────────────────────

    public function loadBulkStats(): void
    {
        $filter = $this->bulkTypeFilter;

        $totalQ = Product::query();
        $seoQ = ProductSeo::query();
        if ($filter) {
            $totalQ->where('type', $filter);
            $productIds = Product::where('type', $filter)->pluck('id');
            $seoQ->whereIn('product_id', $productIds);
        }

        $this->seoStats = [
            'total' => $totalQ->count(),
            'with_seo' => $seoQ->count(),
            'avg_score' => round($seoQ->avg('seo_score') ?? 0, 1),
            'missing_all' => (clone $totalQ)->whereDoesntHave('seo')->count(),
            'score_80_plus' => (clone $seoQ)->where('seo_score','>=',80)->count(),
            'score_0_40' => (clone $seoQ)->where('seo_score','<',40)->count(),
        ];

        $this->scoreDistribution = [];
        for ($i = 0; $i < 100; $i += 20) {
            $min = $i; $max = $i + 19;
            $count = (clone $seoQ)->whereBetween('seo_score',[$min,$max])->count();
            $this->scoreDistribution["{$min}-{$max}"] = $count;
        }

        $baseQ = Product::query();
        if ($filter) $baseQ->where('type', $filter);

        // Score filter replaces the default "needing SEO" condition
        if ($this->bulkScoreFilter === 'missing') {
            $productsQ = (clone $baseQ)->whereDoesntHave('seo');
        } elseif ($this->bulkScoreFilter === 'excellent') {
            $productsQ = (clone $baseQ)->whereHas('seo', fn($q) => $q->where('seo_score','>=',80));
        } elseif ($this->bulkScoreFilter === 'needs_work') {
            $productsQ = (clone $baseQ)->whereHas('seo', fn($q) => $q->whereBetween('seo_score',[40,79]));
        } elseif ($this->bulkScoreFilter === 'critical') {
            $productsQ = (clone $baseQ)->whereHas('seo', fn($q) => $q->where('seo_score','<',40));
        } else {
            $productsQ = (clone $baseQ)->where(function($q){
                $q->whereDoesntHave('seo')
                  ->orWhereHas('seo',fn($q2)=>$q2->whereNull('focus_keyword')->orWhere('seo_score','<',50));
            });
        }
        $productsQ->with('productType');

        // Sort
        if ($this->bulkSort === 'score_desc') {
            $productsQ->leftJoin('product_seo','products.id','=','product_seo.product_id')
                ->orderByRaw('COALESCE(product_seo.seo_score, 0) DESC');
        } elseif ($this->bulkSort === 'score_asc') {
            $productsQ->leftJoin('product_seo','products.id','=','product_seo.product_id')
                ->orderByRaw('COALESCE(product_seo.seo_score, 0) ASC');
        } else {
            $productsQ->latest();
        }

        $this->productsNeedingSeo = $productsQ->select('products.*')->take(30)->get();

        // Reset selection when filter changes
        $this->bulkSelectedIds = [];

        $this->quickWins = [];
        $scorer = app(SeoScorer::class);
        foreach ($this->productsNeedingSeo->take(5) as $product) {
            $suggestions = $scorer->suggestions($product);
            $gain = array_sum(array_map(fn($s)=>(int)($s['points']??0), $suggestions));
            if ($gain > 0) {
                $this->quickWins[] = ['product'=>$product,'suggestions'=>$suggestions,'gain'=>min($gain,100)];
            }
        }
    }

    public function generateBulkSeo(): void
    {
        $products = $this->productsNeedingSeo;

        // If specific products selected, only process those
        if (!empty($this->bulkSelectedIds)) {
            $products = $products->filter(fn($p) => in_array($p->id, $this->bulkSelectedIds));
        }

        if ($products->isEmpty()) {
            Notification::make()->title('No products need SEO')->warning()->send();
            return;
        }

        $this->bulkProgress = true;
        $this->bulkTotal = $products->count();
        $this->bulkDone = 0;
        set_time_limit(max(300, $this->bulkTotal * 10));

        foreach ($products as $product) {
            try {
                $meta = app(AiMetaGenerator::class)->generate($product);
                if (!empty($meta['focus_keyword'])) {
                    app(AiMetaGenerator::class)->apply($product, $meta);
                }
            } catch (\Throwable $e) {
                // skip failures
            }
            $this->bulkDone++;
        }

        @$this->stream(to:'seo-bulk-progress', content:"{$this->bulkDone}/{$this->bulkTotal}", replace:true);

        $this->bulkProgress = false;
        $this->loadBulkStats();
        Notification::make()
            ->title("Bulk SEO: {$this->bulkDone}/{$this->bulkTotal} done")
            ->success()->send();
    }

    public function recalculateAll(): void
    {
        $scorer = app(SeoScorer::class);
        $count = 0;
        foreach (Product::cursor() as $product) {
            $scorer->recalculate($product);
            $count++;
        }
        $this->loadBulkStats();
        Notification::make()->title("Recalculated {$count} products")->success()->send();
    }
}
