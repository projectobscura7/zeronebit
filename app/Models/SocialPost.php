<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialPost extends Model
{
    protected $table = 'social_posts';

    protected $fillable = [
        'product_id', 'platform', 'content_type', 'content',
        'status', 'scheduled_at', 'published_at', 'platform_post_id',
        'platform_url', 'engagement', 'error_message',
    ];

    protected $casts = [
        'content' => 'array',
        'engagement' => 'array',
        'scheduled_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** Scope: posts scheduled for a platform */
    public function scopeForPlatform($query, string $platform)
    {
        return $query->where('platform', $platform);
    }

    /** Scope: posts that are scheduled and not yet published */
    public function scopeUpcoming($query)
    {
        return $query->where('status', 'scheduled')
            ->where('scheduled_at', '>', now());
    }
}
