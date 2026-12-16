<?php

namespace App\Services\Automation;

use App\Models\Product;
use App\Models\SchedulerSetting;
use App\Services\Ai\AiManager;
use App\Services\Content\SeoOptimizer;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * WP-Cron style automation service ported from CPA_Scheduler.
 * Three jobs: daily scan, daily SEO generate, weekly refresh.
 */
class SchedulerService
{
    public function __construct(
        private AiManager $ai,
        private SeoOptimizer $seoOptimizer,
    ) {}

    // ─── Daily Scan ──────────────────────────────────────────────────────────

    public function runDailyScan(bool $force = false): array
    {
        $settings = SchedulerSetting::get();
        if (!$force && !$settings->scan_enabled) {
            return ['status' => 'skipped', 'reason' => 'Disabled'];
        }

        $startTime = microtime(true);
        $processed = 0;
        $queuedSeo = 0;
        $queuedRefresh = 0;

        $postTypes = $settings->post_types ?? ['camera', 'lens', 'accessory'];

        $products = Product::whereIn('type', $postTypes)->get();

        foreach ($products as $product) {
            $processed++;

            // Check if SEO meta is missing
            if (!$product->seo || !$product->seo->focus_keyword) {
                $product->pipeline()->updateOrCreate(
                    ['product_id' => $product->id],
                    ['pipeline_stage' => 'discovered', 'focus_keyword' => null]
                );
                $queuedSeo++;
                continue;
            }

            // Check if content is stale (older than refresh_months)
            $modifiedAt = $product->updated_at;
            $monthsThreshold = $settings->refresh_months ?? 6;
            if ($modifiedAt && $modifiedAt instanceof \Carbon\Carbon && $modifiedAt->lt(now()->subMonths($monthsThreshold))) {
                $product->pipeline()->updateOrCreate(
                    ['product_id' => $product->id],
                    array_merge(
                        $product->pipeline ? ($product->pipeline->toArray() ?? []) : [],
                        ['pipeline_stage' => 'refresh_pending']
                    )
                );
                $queuedRefresh++;
            }
        }

        $settings->update(['last_scan' => now()]);
        $durationMs = round((microtime(true) - $startTime) * 1000);

        $this->logRun('scan', "Scanned {$processed} products", $queuedSeo + $queuedRefresh, $processed - $queuedSeo - $queuedRefresh, [
            'scanned' => $processed,
            'queued_seo' => $queuedSeo,
            'queued_refresh' => $queuedRefresh,
            'duration_ms' => $durationMs,
        ]);

        return [
            'status' => 'success',
            'scanned' => $processed,
            'queued_seo' => $queuedSeo,
            'queued_refresh' => $queuedRefresh,
            'duration_ms' => $durationMs,
        ];
    }

    // ─── Daily Generate ───────────────────────────────────────────────────────

    public function runDailyGenerate(bool $force = false): array
    {
        $settings = SchedulerSetting::get();
        if (!$force && !$settings->generate_enabled) {
            return ['status' => 'skipped', 'reason' => 'Disabled'];
        }

        $startTime = microtime(true);
        $batchCap = $settings->batch_cap ?? 10;

        // Get products in discovered stage that need SEO
        $candidates = Product::whereHas('pipeline', function ($q) {
            $q->where('pipeline_stage', 'discovered');
        })
            ->whereDoesntHave('seo', function ($q) {
                $q->whereNotNull('focus_keyword')->where('focus_keyword', '!=', '');
            })
            ->limit($batchCap)
            ->get();

        $generated = 0;
        $failed = 0;

        foreach ($candidates as $product) {
            try {
                $this->seoOptimizer->generate($product);
                $product->pipeline()->updateOrCreate(
                    ['product_id' => $product->id],
                    ['pipeline_stage' => 'seo_optimized']
                );
                $generated++;
            } catch (\Throwable $e) {
                Log::error('Auto SEO generate failed', [
                    'product_id' => $product->id,
                    'error' => $e->getMessage(),
                ]);
                $failed++;
            }
        }

        $settings->update(['last_generate' => now()]);
        $durationMs = round((microtime(true) - $startTime) * 1000);

        $this->logRun('generate', "Generated SEO for {$generated} products", $generated, $failed, [
            'generated' => $generated,
            'failed' => $failed,
            'batch_cap' => $batchCap,
            'duration_ms' => $durationMs,
        ]);

        return [
            'status' => $failed > 0 && $generated === 0 ? 'failed' : ($failed > 0 ? 'partial' : 'success'),
            'generated' => $generated,
            'failed' => $failed,
            'duration_ms' => $durationMs,
        ];
    }

    // ─── Weekly Refresh ───────────────────────────────────────────────────────

    public function runWeeklyRefresh(bool $force = false): array
    {
        $settings = SchedulerSetting::get();
        if (!$force && !$settings->refresh_enabled) {
            return ['status' => 'skipped', 'reason' => 'Disabled'];
        }

        $startTime = microtime(true);
        $batchCap = $settings->batch_cap ?? 10;

        $candidates = Product::whereHas('pipeline', function ($q) {
            $q->where('pipeline_stage', 'refresh_pending');
        })->limit($batchCap)->get();

        $processed = 0;
        foreach ($candidates as $product) {
            try {
                // Generate refresh brief via AI
                $brief = $this->generateRefreshBrief($product);
                $product->pipeline()->update([
                    'gap_brief' => json_encode($brief),
                    'seo_last_updated' => now(),
                ]);
                $processed++;
            } catch (\Throwable $e) {
                Log::error('Auto refresh brief failed', [
                    'product_id' => $product->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $settings->update(['last_refresh' => now()]);
        $durationMs = round((microtime(true) - $startTime) * 1000);

        $this->logRun('refresh', "Generated refresh briefs for {$processed} products", $processed, 0, [
            'processed' => $processed,
            'duration_ms' => $durationMs,
        ]);

        return [
            'status' => 'success',
            'processed' => $processed,
            'duration_ms' => $durationMs,
        ];
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function generateRefreshBrief(Product $product): array
    {
        $client = $this->ai->client();
        $prompt = "This product review needs a content refresh. Provide specific recommendations for what should be updated.\n\n"
            . "Product: {$product->title}\n"
            . "Type: {$product->type}\n"
            . "Current excerpt: {$product->excerpt}\n\n"
            . "Return JSON with: outdated_info[], new_info_to_add[], seo_improvements[], suggested_title_update (optional).";

        return $client->generateJson(
            'You are an expert content strategist. Output valid JSON only.',
            $prompt
        );
    }

    private function logRun(string $job, string $message, int $processed, int $skipped, array $details = []): void
    {
        DB::table('automation_run_logs')->insert([
            'job' => $job,
            'message' => $message,
            'processed' => $processed,
            'skipped' => $skipped,
            'details' => json_encode($details),
            'status' => $details['status'] ?? ($processed > 0 ? 'success' : 'success'),
            'duration_ms' => $details['duration_ms'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    // ─── Status / Queue Query ─────────────────────────────────────────────────

    public function getQueueCounts(): array
    {
        $discovered = Product::whereHas('pipeline', fn($q) => $q->where('pipeline_stage', 'discovered'))->count();
        $refreshPending = Product::whereHas('pipeline', fn($q) => $q->where('pipeline_stage', 'refresh_pending'))->count();

        return [
            'pending_seo' => $discovered,
            'pending_refresh' => $refreshPending,
            'total' => $discovered + $refreshPending,
        ];
    }

    public function getStatus(): array
    {
        $s = SchedulerSetting::get();

        return [
            'scan' => [
                'enabled' => $s->scan_enabled,
                'last_run' => $s->last_scan?->diffForHumans() ?? 'Never',
                'next_run' => $s->scan_enabled
                    ? "Daily at {$s->scan_time}"
                    : 'Disabled',
            ],
            'generate' => [
                'enabled' => $s->generate_enabled,
                'last_run' => $s->last_generate?->diffForHumans() ?? 'Never',
                'next_run' => $s->generate_enabled
                    ? "Daily at {$s->generate_time}"
                    : 'Disabled',
            ],
            'refresh' => [
                'enabled' => $s->refresh_enabled,
                'last_run' => $s->last_refresh?->diffForHumans() ?? 'Never',
                'next_run' => $s->refresh_enabled
                    ? "{$s->getRefreshDayName()} at {$s->refresh_time}"
                    : 'Disabled',
            ],
        ];
    }

    public function getRunLog(int $limit = 20): array
    {
        return DB::table('automation_run_logs')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get()
            ->toArray();
    }
}
