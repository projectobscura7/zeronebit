<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductPipeline extends Model
{
    protected $table = 'product_pipeline';

    protected $fillable = [
        'product_id', 'pipeline_stage', 'focus_keyword', 'seo_intent',
        'gap_brief', 'gap_quality_gate', 'ai_overview_package',
        'output_format', 'prompt_profile', 'schema_type_hint',
        'internal_link_suggestions', 'seo_quick_wins',
        'seo_internal_targets', 'seo_last_updated',
    ];

    protected $casts = [
        'internal_link_suggestions' => 'array',
        'seo_quick_wins' => 'array',
        'seo_internal_targets' => 'array',
        'seo_last_updated' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
