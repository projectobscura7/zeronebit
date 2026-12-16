<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Page extends Model
{
    protected $fillable = [
        'slug', 'title', 'content',
        'status', 'meta_title', 'meta_description', 'featured_image', 'template',
        'parent_id', 'show_in_header', 'show_in_footer', 'navigation_label', 'sort_order',
    ];

    protected $casts = [
        'show_in_header' => 'boolean',
        'show_in_footer' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function getRouteKeyName(): string { return 'slug'; }

    public function url(): string { return url("/{$this->slug}"); }

    public function parent(): BelongsTo { return $this->belongsTo(Page::class, 'parent_id'); }
    public function children(): HasMany { return $this->hasMany(Page::class, 'parent_id')->where('status', 'published')->orderBy('sort_order'); }

    public function scopePublished($q) { $q->where('status', 'published'); }
    public function scopeInHeader($q) { $q->where('show_in_header', true); }
    public function scopeInFooter($q) { $q->where('show_in_footer', true); }
}
