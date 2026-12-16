<?php

namespace App\Services\Social\Platforms;

use App\Models\SocialPost;
use App\Models\Setting;

class TikTokDriver implements PlatformDriver
{
    public function name(): string { return 'tiktok'; }
    public function label(): string { return 'TikTok'; }

    public function isConfigured(): bool
    {
        return !empty(Setting::get('TIKTOK_ACCESS_TOKEN'));
    }

    public function publish(SocialPost $post): array
    {
        return [
            'success' => false,
            'url' => null,
            'platform_post_id' => null,
            'error' => 'TikTok driver ready but not yet activated. Requires TikTok developer account + Content Posting API approval.',
        ];
    }
}
