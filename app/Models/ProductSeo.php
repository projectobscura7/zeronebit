<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductSeo extends Model
{
    protected $table = 'product_seo';

    protected $fillable = [
        'product_id', 'focus_keyword', 'title', 'description',
        'seo_score', 'pillar_content',
    ];

    protected $casts = [
        'seo_score' => 'integer',
        'pillar_content' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
