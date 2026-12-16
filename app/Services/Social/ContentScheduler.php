<?php

namespace App\Services\Social;

use App\Models\Product;
use App\Models\SocialPost;
use App\Services\Ai\AgentClient;
use Carbon\Carbon;

class ContentScheduler
{
    public function __construct(private AgentClient $agent) {}

    /**
     * Schedule product content for publishing on specified platforms.
     */
    public function schedule(Product $product, array $platforms, ?Carbon $publishAt = null): array
    {
        $results = [];

        foreach ($platforms as $platform) {
            $content = $this->adaptContent($product, $platform);
            $hashtags = $this->generateHashtags($product, $platform);
            $scheduledAt = $publishAt ?? $this->getOptimalTime($platform);

            $content['hashtags'] = $hashtags;

            $post = SocialPost::create([
                'product_id' => $product->id,
                'platform' => $platform,
                'content_type' => in_array($platform, ['youtube', 'tiktok']) ? 'video' : 'image',
                'content' => $content,
                'status' => $publishAt ? 'scheduled' : 'draft',
                'scheduled_at' => $scheduledAt,
            ]);

            $results[] = $post;
        }

        return $results;
    }

    /**
     * Publish a scheduled post now via the Python agent system.
     */
    public function publishNow(SocialPost $post): array
    {
        $content = $post->content ?? [];
        $result = $this->agent->publishSocial(
            productId: $post->product_id,
            platforms: [$post->platform],
            content: $content['description'] ?? $content['caption'] ?? '',
        );

        $post->update([
            'status' => empty($result['error']) ? 'published' : 'failed',
            'published_at' => now(),
            'platform_post_id' => $result['post_id'] ?? null,
            'platform_url' => $result['post_url'] ?? null,
            'error_message' => $result['error'] ?? null,
        ]);

        return $result;
    }

    /**
     * Get the optimal publishing time for a platform based on general best practices.
     */
    public function getOptimalTime(string $platform): Carbon
    {
        return match ($platform) {
            'youtube' => now()->addDay()->setHour(14)->setMinute(0),   // 2pm weekdays
            'instagram' => now()->addDay()->setHour(12)->setMinute(0), // noon
            'facebook' => now()->addDay()->setHour(13)->setMinute(0),  // 1pm
            'tiktok' => now()->addDay()->setHour(19)->setMinute(0),    // 7pm
            default => now()->addHour(),
        };
    }

    /**
     * Generate platform-optimized hashtags for a product.
     */
    public function generateHashtags(Product $product, string $platform): array
    {
        $base = [
            str_replace(' ', '', ucwords($product->brand ?? '')),
            str_replace(' ', '', $product->type),
        ];

        $platformTags = match ($platform) {
            'instagram' => [
                'camerareview', 'cameragear', 'photography', 'photographylovers',
                'camerareview', 'techreview', 'productreview', 'contentcreator',
                'cameracomparison', 'bestcamera', 'gearreview', 'camerasetup',
                'photographytips', 'cameratest', 'newcamera', 'camerarelease',
                'sonyalpha', 'canonphotography', 'nikonphotography',
            ],
            'tiktok' => [
                'cameratok', 'camerareview', 'techtok', 'photographytips',
            ],
            'youtube' => [], // YouTube uses tags differently
            'facebook' => ['camerareview', 'photography'],
            default => [],
        };

        return array_unique(array_merge(
            array_slice($base, 0, 2),
            $platformTags,
        ));
    }

    /**
     * Adapt product content for a specific platform.
     */
    public function adaptContent(Product $product, string $platform): array
    {
        $title = $product->title;
        $excerpt = $product->excerpt ?? '';
        $brand = $product->brand ?? '';

        return match ($platform) {
            'youtube' => [
                'title' => "{$title} Review — Is It Worth It in " . date('Y') . "?",
                'description' => "Full in-depth review of the {$brand} {$title}.\n\n"
                    . "{$excerpt}\n\n"
                    . "Subscribe for more camera reviews!\n"
                    . "#camera #review #{$product->type}",
                'tags' => [$product->type, $brand, 'review', 'camera', 'photography'],
            ],
            'instagram' => [
                'caption' => "Quick take on the {$brand} {$title} 🔥\n\n"
                    . "{$excerpt}\n.\n"
                    . "Full review on our website — link in bio!\n"
                    . ".\n.\n.\n",
                'media_type' => 'REELS',
            ],
            'tiktok' => [
                'caption' => "Should you buy the {$brand} {$title}? 🤔\n"
                    . "Full review on our site!\n"
                    . "#cameratok #camerareview",
            ],
            'facebook' => [
                'title' => "Review: {$brand} {$title}",
                'description' => "We tested the {$brand} {$title} extensively. Here's what we found:\n\n"
                    . "{$excerpt}\n\n"
                    . "Read the full review on our website. What do you think — worth the investment?",
            ],
            default => ['title' => $title, 'description' => $excerpt],
        };
    }
}
