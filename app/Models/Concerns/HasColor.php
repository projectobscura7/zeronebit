<?php

namespace App\Models\Concerns;

trait HasColor
{
    protected static array $palette = [
        '#00ff9d', '#3b82f6', '#a78bfa', '#f59e0b',
        '#10b981', '#ef4444', '#06b6d4', '#ec4899',
        '#f97316', '#8b5cf6', '#eab308', '#14b8a6',
    ];

    public function getColorAttribute(): string
    {
        return self::$palette[crc32($this->name) % count(self::$palette)];
    }
}
