<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SchedulerSetting extends Model
{
    protected $table = 'scheduler_settings';

    protected $fillable = [
        'scan_enabled', 'generate_enabled', 'refresh_enabled',
        'batch_cap', 'post_types', 'refresh_months',
        'last_scan', 'last_generate', 'last_refresh',
        'scan_time', 'generate_time', 'refresh_time', 'refresh_day',
    ];

    protected $casts = [
        'scan_enabled' => 'bool',
        'generate_enabled' => 'bool',
        'refresh_enabled' => 'bool',
        'post_types' => 'array',
        'last_scan' => 'datetime',
        'last_generate' => 'datetime',
        'last_refresh' => 'datetime',
        'refresh_day' => 'integer',
    ];

    public static function get(): self
    {
        return static::firstOrCreate([], [
            'scan_enabled' => false,
            'generate_enabled' => false,
            'refresh_enabled' => false,
            'batch_cap' => 10,
            'post_types' => ['camera', 'lens', 'accessory'],
            'refresh_months' => 6,
            'scan_time' => '02:00',
            'generate_time' => '02:30',
            'refresh_time' => '03:00',
            'refresh_day' => 0,
        ]);
    }

    public function getRefreshDayName(): string
    {
        return match ((int) ($this->refresh_day ?? 0)) {
            0 => 'Sundays', 1 => 'Mondays', 2 => 'Tuesdays',
            3 => 'Wednesdays', 4 => 'Thursdays', 5 => 'Fridays',
            6 => 'Saturdays', default => 'Sundays',
        };
    }
}
