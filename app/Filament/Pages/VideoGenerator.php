<?php

namespace App\Filament\Pages;

use App\Models\Product;
use App\Services\Ai\AgentClient;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class VideoGenerator extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-video-camera';
    protected static ?string $navigationGroup = 'AI Studio';
    protected static ?int $navigationSort = 8;
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $title = 'Video Generator';
    protected static string $view = 'filament.pages.video-generator';

    public ?int $productId = null;
    public array $platforms = ['youtube'];
    public bool $voiceover = true;
    public bool $captions = true;
    public bool $music = true;
    public bool $loading = false;
    public ?array $lastResult = null;
    public ?string $script = null;

    public function generateScript(): void
    {
        if (!$this->productId) return;

        $this->loading = true;
        try {
            $product = Product::findOrFail($this->productId);
            $agent = app(AgentClient::class);

            // Build prompt for script generation
            $features = is_array($product->specs) ? implode(', ', array_keys($product->specs)) : '';
            $result = $agent->generateContent(
                type: $product->type,
                name: $product->title,
                brand: $product->brand ?? '',
                specs: $features,
                profile: 'deep',
                format: 'article',
            );

            $content = $result['result']['content'] ?? ($result['result']['raw_content'] ?? '');
            $this->script = $this->buildVideoScript($product, $content);

            Notification::make()->title('Script generated!')->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Script generation failed')->body($e->getMessage())->danger()->send();
        }

        $this->loading = false;
    }

    public function produce(): void
    {
        if (!$this->productId) return;

        $this->loading = true;
        $this->lastResult = null;

        try {
            $agent = app(AgentClient::class);
            $result = $agent->generateVideo(
                productId: $this->productId,
                platforms: $this->platforms,
                voiceover: $this->voiceover,
                captions: $this->captions,
            );

            $this->lastResult = $result;

            Notification::make()
                ->title('Video production started!')
                ->body('Platforms: ' . implode(', ', $this->platforms))
                ->success()
                ->send();
        } catch (\Throwable $e) {
            Notification::make()->title('Production failed')->body($e->getMessage())->danger()->send();
        }

        $this->loading = false;
    }

    public function getPlatformOptions(): array
    {
        return [
            'youtube' => 'YouTube (16:9, 5-10min)',
            'reel' => 'Instagram Reel (9:16, 60-90s)',
            'ig-post' => 'Instagram Post (1:1, 60-90s)',
            'tiktok' => 'TikTok (9:16, 30-60s)',
            'facebook' => 'Facebook (16:9, 2-3min)',
        ];
    }

    private function buildVideoScript(Product $product, string $content): string
    {
        $platform = $this->platforms[0] ?? 'youtube';
        $name = $product->title;
        $brand = $product->brand ?? '';
        $excerpt = $product->excerpt ?? '';

        $template = match ($platform) {
            'youtube' => "[0:00] INTRO — Hook: Are you looking for the best {$name}?\n"
                . "[0:30] Overview of {$brand} {$name}\n"
                . "[1:00] Key Specifications\n"
                . "[2:00] Real-World Performance\n"
                . "[4:00] Pros and Cons\n"
                . "[6:00] vs Competitors\n"
                . "[7:30] Who Is This For?\n"
                . "[8:30] Final Verdict + CTA",
            'tiktok', 'reel' => "[0:00] HOOK (3s): The {$name} changed everything\n"
                . "[0:05] Quick specs rundown\n"
                . "[0:15] The ONE thing you need to know\n"
                . "[0:25] Who should buy this\n"
                . "[0:35] Price + CTA to website",
            default => "[0:00] Intro — {$brand} {$name}\n"
                . "[0:30] Key Features\n"
                . "[1:00] Performance\n"
                . "[1:30] Verdict + CTA",
        };

        return $template . "\n\n---\nProduct excerpt: {$excerpt}\n\nGenerated from AI content. Edit before production.";
    }
}
