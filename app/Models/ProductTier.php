<?php

namespace App\Models;

use App\Models\Concerns\HasColor;
use Illuminate\Database\Eloquent\Model;

class ProductTier extends Model
{
    use HasColor;
    protected $table = 'product_tiers';
    protected $fillable = [
        'product_group_id', 'name', 'slug', 'icon', 'description', 'sort_order',
        'seo_title', 'meta_description', 'focus_keyword', 'content', 'image', 'status',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'ai_generated_at' => 'datetime',
    ];

    public function group()
    {
        return $this->belongsTo(ProductGroup::class, 'product_group_id');
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'product_tier_id');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function url(): string
    {
        return url("/tiers/{$this->slug}");
    }

    public function isPublished(): bool
    {
        return (string)$this->status === 'published' || $this->status == 1 || $this->status === true;
    }
}
