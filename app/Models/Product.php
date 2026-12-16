<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Product extends Model implements HasMedia
{
    use InteractsWithMedia;
    protected $fillable = [
        'type', 'slug', 'title', 'content', 'excerpt',
        'brand', 'rating', 'badge', 'subtitle', 'amazon_link',
        'amazon_links_in_content', 'specs', 'ai_modules', 'thumbnail_url',
        'product_group_id', 'product_type_id', 'product_category_id', 'product_tier_id',
    ];

    protected $casts = [
        'rating' => 'float',
        'amazon_links_in_content' => 'array',
        'specs' => 'array',
        'ai_modules' => 'array',
    ];

    // Relationships
    public function seo(): HasOne { return $this->hasOne(ProductSeo::class); }
    public function categories(): BelongsToMany { return $this->belongsToMany(Category::class); }
    public function group() { return $this->belongsTo(ProductGroup::class, 'product_group_id'); }
    public function productType() { return $this->belongsTo(ProductType::class, 'product_type_id'); }
    public function productCategory() { return $this->belongsTo(ProductCategory::class, 'product_category_id'); }
    public function productTier() { return $this->belongsTo(ProductTier::class, 'product_tier_id'); }

    public function pipeline(): HasOne
    {
        return $this->hasOne(ProductPipeline::class);
    }

    // Media Library
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('thumbnail')->singleFile();
        $this->addMediaCollection('gallery');
    }

    public function getThumbnailUrl(): ?string
    {
        return $this->getFirstMediaUrl('thumbnail') ?: $this->getRawOriginal('thumbnail_url') ?: null;
    }

    // Accessor: auto-fallback to media library for all existing blade views
    public function getThumbnailUrlAttribute(): ?string
    {
        return $this->getThumbnailUrl();
    }

    // Route key
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    // URL for sitemap
    public function url(): string
    {
        return url(match ($this->type) {
            'camera' => "/cameras/{$this->slug}",
            'lens' => "/lenses/{$this->slug}",
            'accessory' => "/accessories/{$this->slug}",
            default => "/products/{$this->slug}",
        });
    }

    protected static function booted(): void
    {
        static::created(function (Product $product) {
            \App\Events\Automation\TriggerEvent::dispatch('product.created', [
                'product_id' => $product->id,
                'type' => $product->type,
            ]);
        });
    }
}
