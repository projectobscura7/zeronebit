<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformCredential extends Model
{
    protected $table = 'platform_credentials';
    protected $fillable = ['platform', 'key', 'value'];

    /** Get a credential value for a platform */
    public static function getKey(string $platform, string $key, mixed $default = null): ?string
    {
        return static::where('platform', $platform)->where('key', $key)->value('value') ?? $default;
    }

    /** Set a credential */
    public static function setKey(string $platform, string $key, string $value): void
    {
        static::updateOrCreate(['platform' => $platform, 'key' => $key], ['value' => $value]);
    }
}
