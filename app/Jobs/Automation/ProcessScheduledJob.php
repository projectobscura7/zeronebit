<?php

namespace App\Jobs\Automation;

use App\Services\Automation\SchedulerService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;

class ProcessScheduledJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 1;
    public $timeout = 600;

    public function __construct(
        public string $type,
        public bool $force = true,
    ) {}

    public function handle(SchedulerService $scheduler): void
    {
        $cacheKey = "automation_progress_{$this->type}";

        Cache::put($cacheKey, [
            'status' => 'running',
            'result' => null,
            'started_at' => now()->toIso8601String(),
        ], now()->addHour());

        $result = match ($this->type) {
            'scan'     => $scheduler->runDailyScan($this->force),
            'generate' => $scheduler->runDailyGenerate($this->force),
            'refresh'  => $scheduler->runWeeklyRefresh($this->force),
        };

        Cache::put($cacheKey, [
            'status' => 'completed',
            'result' => $result,
            'finished_at' => now()->toIso8601String(),
        ], now()->addHour());
    }
}
