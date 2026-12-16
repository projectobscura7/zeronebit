<?php

namespace App\Console\Commands;

use App\Services\Automation\SchedulerService;
use Illuminate\Console\Command;

class CpaGenerateCommand extends Command
{
    protected $signature = 'cpa:generate {--force : Run even if disabled}';
    protected $description = 'Daily generate: apply AI-generated SEO meta to pending products';

    public function handle(SchedulerService $scheduler): int
    {
        $this->info('Running daily SEO generate...');

        $result = $scheduler->runDailyGenerate($this->option('force'));

        if ($result['status'] === 'skipped') {
            $this->warn('Generate is disabled. Use --force to override.');
            return 0;
        }

        $this->info("Generated: {$result['generated']}");
        $this->info("Failed: {$result['failed']}");
        $this->info("Duration: {$result['duration_ms']}ms");

        return $result['status'] === 'failed' ? 1 : 0;
    }
}
