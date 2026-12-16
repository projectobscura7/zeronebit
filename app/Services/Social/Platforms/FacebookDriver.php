<?php

namespace App\Services\Social\Platforms;

use App\Models\SocialPost;
use App\Models\Setting;

class FacebookDriver implements PlatformDriver
{
    public function name(): string { return 'facebook'; }
    public function label(): string { return 'Facebook'; }

    public function isConfigured(): bool
    {
        return !empty(Setting::get('FACEBOOK_PAGE_ID'))
            && !empty(Setting::get('FACEBOOK_ACCESS_TOKEN'));
    }

    public function publish(SocialPost $post): array
    {
        $pageId = Setting::get('FACEBOOK_PAGE_ID');
        $token = Setting::get('FACEBOOK_ACCESS_TOKEN');
        $content = $post->content ?? [];

        // Stub — Graph API endpoint: POST /{page-id}/feed
        return [
            'success' => false,
            'url' => null,
            'platform_post_id' => null,
            'error' => 'Facebook driver ready but not yet activated. Configure FACEBOOK_PAGE_ID and FACEBOOK_ACCESS_TOKEN.',
        ];
    }
}
