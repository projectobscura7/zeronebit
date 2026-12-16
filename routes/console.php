<?php

use App\Models\SchedulerSetting;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// CP Agent Automation — reads schedule times from DB
if (Schema::hasTable('scheduler_settings')) {
    $s = SchedulerSetting::get();

    Schedule::command('cpa:scan')
        ->dailyAt($s->scan_time ?? '02:00')
        ->when(fn() => SchedulerSetting::get()->scan_enabled);

    Schedule::command('cpa:generate')
        ->dailyAt($s->generate_time ?? '02:30')
        ->when(fn() => SchedulerSetting::get()->generate_enabled);

    Schedule::command('cpa:refresh')
        ->weeklyOn((int) ($s->refresh_day ?? 0), $s->refresh_time ?? '03:00')
        ->when(fn() => SchedulerSetting::get()->refresh_enabled);
}
