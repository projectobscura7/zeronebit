<?php

namespace App\Filament\Pages;

use App\Models\Product;
use App\Services\Social\AiSocialGenerator;
use App\Services\Social\ContentScheduler;
use App\Services\Social\Platforms\PlatformRegistry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class DistributionHub extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-share';
    protected static ?string $navigationGroup = 'AI Studio';
    protected static ?int $navigationSort = 6;
    protected static ?string $title = 'Distribution Hub';
    protected ?string $heading = '';
    protected static string $view = 'filament.pages.distribution-hub';

    public ?int $selectedProductId = null;
    public string $productSearch = '';
    public string $productTypeFilter = '';
    public array $selectedPlatforms = [];
    public bool $loading = false;
    public ?array $socialPreview = null;
    public array $socialEdited = [];
    public array $upcomingPosts = [];
    public array $publishedPosts = [];
    public ?array $selectedProductPreview = null;
    public int $cursorIndex = 0;

    public function setTypeFilter(string $type): void
    {
        $this->productTypeFilter = $this->productTypeFilter === $type ? '' : $type;
        $this->cursorIndex = 0;
    }

    public function getFilteredProductsProperty(): array
    {
        $query = Product::whereNotNull('content')->where('content', '!=', '')->select('id', 'type', 'title', 'brand', 'excerpt', 'rating');
        if ($this->productTypeFilter) {
            $query->where('type', $this->productTypeFilter);
        }
        if ($this->productSearch) {
            $s = $this->productSearch;
            $query->where(function ($q) use ($s) {
                $q->where('title', 'LIKE', "%{$s}%")
                  ->orWhere('brand', 'LIKE', "%{$s}%")
                  ->orWhere('type', 'LIKE', "%{$s}%");
            });
        }
        return $query->orderByDesc('updated_at')->limit(100)->get()->toArray();
    }

    public function updatedSelectedProductId(int $id): void
    {
        $p = Product::select('id','type','title','brand','excerpt','rating','content')->find($id);
        $this->selectedProductPreview = $p ? [
            'id' => $p->id, 'type' => $p->type, 'title' => $p->title,
            'brand' => $p->brand, 'excerpt' => $p->excerpt, 'rating' => $p->rating,
            'preview' => \Illuminate\Support\Str::limit(strip_tags(\Illuminate\Support\Str::markdown($p->content ?? '')), 300),
        ] : null;
    }

    public function selectCursorProduct(): void
    {
        $products = $this->filteredProducts;
        if (isset($products[$this->cursorIndex])) {
            $this->selectedProductId = $products[$this->cursorIndex]['id'];
            $this->updatedSelectedProductId($this->selectedProductId);
        }
    }

    public function moveCursorUp(): void
    {
        if ($this->cursorIndex > 0) $this->cursorIndex--;
    }

    public function moveCursorDown(): void
    {
        $max = count($this->filteredProducts) - 1;
        if ($this->cursorIndex < $max) $this->cursorIndex++;
    }

    public function mount(): void
    {
        $this->refreshData();
    }

    public function refreshData(): void
    {
        $sp = \App\Models\SocialPost::class;
        if (method_exists($sp, 'upcoming')) {
            $this->upcomingPosts = $sp::upcoming()->with('product')->orderBy('scheduled_at')->get()->toArray();
            $this->publishedPosts = $sp::where('status', 'published')->with('product')->orderByDesc('published_at')->limit(20)->get()->toArray();
        }
    }

    public function generateSocial(): void
    {
        if (!$this->selectedProductId) {
            Notification::make()->title('Select a product first')->warning()->send();
            return;
        }

        $this->loading = true;
        $this->socialPreview = null;
        $this->socialEdited = [];

        try {
            $product = Product::findOrFail($this->selectedProductId);
            $generator = app(AiSocialGenerator::class);
            $this->socialPreview = $generator->generate($product);
            Notification::make()->title('Social content generated!')->body('Review and edit below, then schedule')->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Generation failed')->body($e->getMessage())->danger()->send();
        }

        $this->loading = false;
    }

    public function scheduleProduct(): void
    {
        if (!$this->selectedProductId || empty($this->selectedPlatforms)) {
            Notification::make()->title('Select a product and at least one platform')->warning()->send();
            return;
        }

        $this->loading = true;
        try {
            $product = Product::findOrFail($this->selectedProductId);
            $scheduler = app(ContentScheduler::class);

            // Use edited content if available
            if (!empty($this->socialEdited)) {
                $scheduler->setCustomContent($this->socialEdited);
            }

            $posts = $scheduler->schedule($product, $this->selectedPlatforms);
            Notification::make()
                ->title('Scheduled ' . count($posts) . ' post(s)')
                ->body('Platforms: ' . implode(', ', $this->selectedPlatforms))
                ->success()->send();

            $this->selectedProductId = null;
            $this->selectedPlatforms = [];
            $this->socialPreview = null;
            $this->socialEdited = [];
        } catch (\Throwable $e) {
            Notification::make()->title('Schedule failed')->body($e->getMessage())->danger()->send();
        }

        $this->loading = false;
        $this->refreshData();
    }

    public function publishPost(int $postId): void
    {
        $post = \App\Models\SocialPost::findOrFail($postId);
        \App\Jobs\Social\PublishSocialPost::dispatch($postId);

        $post->update(['status' => 'queued']);
        Notification::make()
            ->title('Post queued for publishing')
            ->body('Platform: ' . ucfirst($post->platform))
            ->success()->send();

        $this->refreshData();
    }

    public function deletePost(int $postId): void
    {
        \App\Models\SocialPost::where('id', $postId)->delete();
        $this->refreshData();
        Notification::make()->title('Post removed')->success()->send();
    }

    public function getPlatformStatusProperty(): array
    {
        $registry = \App\Services\Social\Platforms\PlatformRegistry::boot();
        $status = [];
        foreach ($registry->all() as $name => $driver) {
            $status[$name] = [
                'label' => $driver->label(),
                'configured' => $driver->isConfigured(),
            ];
        }
        return $status;
    }

    public function getPlatformOptions(): array
    {
        return [
            'youtube' => 'YouTube',
            'instagram' => 'Instagram',
            'facebook' => 'Facebook',
            'tiktok' => 'TikTok',
            'twitter' => 'X / Twitter',
        ];
    }
}
