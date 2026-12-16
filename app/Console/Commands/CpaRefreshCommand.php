<?php

namespace App\Console\Commands;

use App\Services\Automation\SchedulerService;
use Illuminate\Console\Command;

class CpaRefreshCommand extends Command
{
    protected $signature = 'cpa:refresh {--force : Run even if disabled}';
    protected $description = 'Weekly refresh: generate content refresh briefs for stale posts';

    public function handle(SchedulerService $scheduler): int
    {
        $this->info('Running weekly refresh...');

        $result = $scheduler->runWeeklyRefresh($this->option('force'));

        if ($result['status'] === 'skipped') {
            $this->warn('Refresh is disabled. Use --force to override.');
            return 0;
        }

        $this->info("Processed: {$result['processed']}");
        $this->info("Duration: {$result['duration_ms']}ms");

        return 0;
    }
}
