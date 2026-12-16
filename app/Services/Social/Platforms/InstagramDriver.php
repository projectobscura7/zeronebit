<?php

namespace App\Services\Social\Platforms;

use App\Models\SocialPost;
use App\Models\Setting;

class InstagramDriver implements PlatformDriver
{
    public function name(): string { return 'instagram'; }
    public function label(): string { return 'Instagram'; }

    public function isConfigured(): bool
    {
        return !empty(Setting::get('INSTAGRAM_BUSINESS_ID'))
            && !empty(Setting::get('FACEBOOK_ACCESS_TOKEN'));
    }

    public function publish(SocialPost $post): array
    {
        return [
            'success' => false,
            'url' => null,
            'platform_post_id' => null,
            'error' => 'Instagram driver ready but not yet activated. Requires Business/Creator account linked to Facebook Page.',
        ];
    }
}
