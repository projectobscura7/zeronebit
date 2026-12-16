<?php

namespace App\Services\Social\Platforms;

use App\Models\SocialPost;

interface PlatformDriver
{
    /** Machine name: twitter, facebook, instagram, youtube, tiktok */
    public function name(): string;

    /** Human label */
    public function label(): string;

    /** Check if API credentials are configured and valid */
    public function isConfigured(): bool;

    /** Publish a post. Returns ['success'=>bool,'url'=>string|null,'error'=>string|null] */
    public function publish(SocialPost $post): array;
}
