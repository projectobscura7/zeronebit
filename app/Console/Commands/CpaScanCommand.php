<?php

namespace App\Console\Commands;

use App\Services\Automation\SchedulerService;
use Illuminate\Console\Command;

class CpaScanCommand extends Command
{
    protected $signature = 'cpa:scan {--force : Run even if disabled}';
    protected $description = 'Daily scan: detect products missing SEO meta or with stale content';

    public function handle(SchedulerService $scheduler): int
    {
        $this->info('Running daily scan...');

        $result = $scheduler->runDailyScan($this->option('force'));

        if ($result['status'] === 'skipped') {
            $this->warn('Scan is disabled. Use --force to override.');
            return 0;
        }

        $this->info("Scanned: {$result['scanned']}");
        $this->info("Queued for SEO: {$result['queued_seo']}");
        $this->info("Queued for refresh: {$result['queued_refresh']}");
        $this->info("Duration: {$result['duration_ms']}ms");

        return 0;
    }
}
