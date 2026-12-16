<?php

namespace App\Services\Social\Platforms;

use App\Models\SocialPost;
use App\Models\Setting;

class YouTubeDriver implements PlatformDriver
{
    public function name(): string { return 'youtube'; }
    public function label(): string { return 'YouTube'; }

    public function isConfigured(): bool
    {
        return !empty(Setting::get('YOUTUBE_CLIENT_ID'))
            && !empty(Setting::get('YOUTUBE_REFRESH_TOKEN'));
    }

    public function publish(SocialPost $post): array
    {
        return [
            'success' => false,
            'url' => null,
            'platform_post_id' => null,
            'error' => 'YouTube driver ready but not yet activated. Requires Google OAuth + Data API v3 credentials.',
        ];
    }
}
