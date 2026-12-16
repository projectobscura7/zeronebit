<?php

namespace App\Jobs\Social;

use App\Models\SocialPost;
use App\Services\Social\Platforms\PlatformRegistry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class PublishSocialPost implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $backoff = [60, 300, 900]; // 1min, 5min, 15min
    public $timeout = 300;

    public function __construct(public int $postId) {}

    public function handle(): void
    {
        $post = SocialPost::findOrFail($this->postId);
        $registry = PlatformRegistry::boot();
        $driver = $registry->get($post->platform);

        if (!$driver) {
            $this->failLog($post, 'No driver registered for platform: ' . $post->platform);
            return;
        }

        if (!$driver->isConfigured()) {
            $this->failLog($post, $driver->label() . ' driver not configured. Add API credentials in AI Settings.');
            return;
        }

        $post->update(['status' => 'publishing']);

        $result = $driver->publish($post);

        if ($result['success'] ?? false) {
            $post->update([
                'status' => 'published',
                'platform_post_id' => $result['platform_post_id'] ?? null,
                'platform_url' => $result['url'] ?? null,
                'published_at' => now(),
            ]);
            $this->logRun($post, 'success', $result['url'] ?? 'Posted');
        } else {
            $error = $result['error'] ?? 'Unknown error';
            $post->update(['status' => 'failed']);
            $this->logRun($post, 'failed', $error);
            throw new \RuntimeException($error);
        }
    }

    private function failLog(SocialPost $post, string $error): void
    {
        $post->update(['status' => 'failed']);
        DB::table('social_post_logs')->insert([
            'social_post_id' => $post->id,
            'status' => 'failed',
            'message' => $error,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function logRun(SocialPost $post, string $status, string $message): void
    {
        DB::table('social_post_logs')->insert([
            'social_post_id' => $post->id,
            'status' => $status,
            'message' => $message,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
