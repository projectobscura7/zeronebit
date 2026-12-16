<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Route;

class ProductGroup extends Model
{
    protected $fillable = ['name', 'slug', 'icon', 'description', 'sort_order'];

    public function types(): HasMany
    {
        return $this->hasMany(ProductType::class, 'product_group_id')->orderBy('sort_order');
    }

    public function categories(): HasMany
    {
        return $this->hasMany(ProductCategory::class, 'product_group_id')->orderBy('sort_order');
    }

    public function tiers(): HasMany
    {
        return $this->hasMany(ProductTier::class, 'product_group_id')->orderBy('sort_order');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'product_group_id');
    }

    /**
     * Resolve the public archive URL for this group.
     *
     * Existing groups keep their SEO routes. New groups can either supply a
     * route name / path via config('gear_groups.groups.{slug}.archive_url')
     * or rely on a matching top-level slug route.
     */
    public function archiveUrl(): string
    {
        $configured = config("gear_groups.groups.{$this->slug}.archive_url");

        if (is_string($configured) && $configured !== '') {
            return Route::has($configured) ? route($configured) : url($configured);
        }

        return match ($this->slug) {
            'cameras' => route('cameras.index'),
            'lenses' => route('lenses.index'),
            'accessories' => route('accessories.index'),
            default => route('gear.index', $this->slug),
        };
    }
}
