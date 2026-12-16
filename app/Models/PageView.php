<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PageView extends Model
{
    public $timestamps = false;
    protected $fillable = ['url', 'route_name', 'entity_type', 'entity_id', 'ip_hash', 'user_agent', 'referer', 'session_id', 'created_at'];
    protected $casts = ['created_at' => 'datetime'];
}
