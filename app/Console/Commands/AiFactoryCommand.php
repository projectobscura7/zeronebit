<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\Ai\AgentClient;
use Illuminate\Console\Command;

class AiFactoryCommand extends Command
{
    protected $signature = 'ai:factory
        {--product= : Product name to generate content for}
        {--type=camera : Product type (camera, lens, accessory)}
        {--brand= : Product brand}
        {--specs= : Key specifications}
        {--all-platforms : Generate for all platforms}
        {--images : Generate images}
        {--videos : Generate videos}
        {--publish : Publish to social media}';

    protected $description = 'Complete AI content factory: content → images → videos → publish';

    public function handle(AgentClient $agent): int
    {
        $this->info('┌─────────────────────────────────────┐');
        $this->info('│     AI Content Factory              │');
        $this->info('└─────────────────────────────────────┘');

        // Check agent service
        $this->info('Checking agent service...');
        if (!$agent->isHealthy()) {
            $this->warn('Python agent service is not reachable at ' . env('AGENT_API_URL', 'http://127.0.0.1:8000'));
            $this->warn('Start it with: cd agents && python main.py');
            $this->warn('Falling back to Laravel-native generation...');
        } else {
            $this->info('Agent service healthy ✓');
        }

        $productName = $this->option('product');
        $type = $this->option('type');
        $brand = $this->option('brand');
        $specs = $this->option('specs');

        if (!$productName) {
            // Pick a random product
            $product = Product::where('type', $type)->inRandomOrder()->first();
            if (!$product) {
                $this->error("No {$type} products found in database.");
                return 1;
            }
            $productName = $product->title;
            $brand = $product->brand;
            $this->info("Using random product: {$brand} {$productName}");
        }

        $platforms = [];
        if ($this->option('all-platforms')) {
            $platforms = ['youtube', 'instagram', 'facebook', 'tiktok'];
        }
        $generateImages = $this->option('images') || $this->option('all-platforms');
        $generateVideos = $this->option('videos') || $this->option('all-platforms');
        $publish = $this->option('publish');

        // Step 1: Generate Content
        $this->info("\n[1/4] Generating content for: {$brand} {$productName}...");
        $this->newLine();

        $result = $agent->fullPipeline(
            type: $type,
            name: $productName,
            brand: $brand ?? '',
            specs: $specs ?? '',
            platforms: $platforms,
            images: $generateImages,
            videos: $generateVideos,
            publish: $publish,
        );

        // Display results
        $this->newLine();
        $this->info('┌─────────────────────────────────────┐');
        $this->info('│     Pipeline Complete               │');
        $this->info('└─────────────────────────────────────┘');

        if (!empty($result['content'])) {
            $this->info('Content: ✓ Generated');
        }
        if ($generateImages) {
            $imgCount = count($result['images'] ?? []);
            $this->info("Images: {$imgCount} batches generated");
        }
        if ($generateVideos) {
            $vidCount = count($result['videos'] ?? []);
            $this->info("Videos: {$vidCount} produced");
        }
        if ($publish) {
            $pubCount = count($result['posts'] ?? []);
            $this->info("Published: {$pubCount} posts");
        }

        $errors = $result['errors'] ?? [];
        if (!empty($errors)) {
            $this->newLine();
            $this->error('Errors:');
            foreach ($errors as $error) {
                $this->line("  - {$error}");
            }
        }

        $duration = $result['total_duration_seconds'] ?? 0;
        $this->info("\nTotal duration: {$duration}s");

        return empty($errors) ? 0 : 1;
    }
}
