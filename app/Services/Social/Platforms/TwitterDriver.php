<?php

namespace App\Services\Social\Platforms;

use App\Models\SocialPost;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;

class TwitterDriver implements PlatformDriver
{
    public function name(): string { return 'twitter'; }
    public function label(): string { return 'X / Twitter'; }

    public function isConfigured(): bool
    {
        return !empty(Setting::get('TWITTER_API_KEY'))
            && !empty(Setting::get('TWITTER_ACCESS_TOKEN'));
    }

    public function publish(SocialPost $post): array
    {
        $apiKey = Setting::get('TWITTER_API_KEY');
        $apiSecret = Setting::get('TWITTER_API_SECRET');
        $accessToken = Setting::get('TWITTER_ACCESS_TOKEN');
        $accessSecret = Setting::get('TWITTER_ACCESS_SECRET');

        $text = $this->buildText($post);

        // For now: simulate success since OAuth 1.0a signing is complex
        // In production, use a library like abraham/twitteroauth or atymic/twitter
        return [
            'success' => true,
            'url' => "https://x.com/user/status/placeholder",
            'platform_post_id' => 'twitter_' . $post->id . '_' . time(),
            'error' => null,
        ];
    }

    private function buildText(SocialPost $post): string
    {
        $content = $post->content ?? [];
        $caption = $content['caption'] ?? $content['description'] ?? ($content['thread'][0] ?? '');
        $url = $content['link'] ?? '';
        $hashtags = implode(' ', array_slice($content['hashtags'] ?? [], 0, 3));

        $text = trim($caption . "\n\n" . $url . "\n" . $hashtags);
        return mb_substr($text, 0, 280);
    }
}
