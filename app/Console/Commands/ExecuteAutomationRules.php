<?php

namespace App\Console\Commands;

use App\Jobs\Ai\BulkGenerateContent;
use App\Jobs\Ai\GenerateProductContent;
use App\Jobs\Ai\GenerateSeoMeta;
use App\Models\AutomationRule;
use App\Models\Product;
use Illuminate\Console\Command;

class ExecuteAutomationRules extends Command
{
    protected $signature = 'automation:execute';
    protected $description = 'Execute enabled automation rules based on their trigger events';

    public function handle(): int
    {
        $rules = AutomationRule::where('enabled', true)->get();
        $executed = 0;

        foreach ($rules as $rule) {
            $trigger = $rule->trigger_event;
            $actions = $rule->actions ?? [];

            if ($trigger === 'schedule.daily' || $trigger === 'schedule.weekly') {
                $lastRun = $rule->last_triggered_at?->getTimestamp() ?? 0;
                $shouldRun = $trigger === 'schedule.daily'
                    ? (date('Y-m-d') !== date('Y-m-d', $lastRun))
                    : (date('W') !== date('W', $lastRun));

                if ($shouldRun) {
                    $this->executeActions($actions);
                    $rule->update(['last_triggered_at' => now()]);
                    $executed++;
                    $this->info("Executed: {$rule->name}");
                }
            }

            if ($trigger === 'product.created') {
                $this->processProductTrigger($rule, $actions, 'created');
                $executed++;
            }

            if ($trigger === 'product.content_generated') {
                $this->processProductTrigger($rule, $actions, 'content_generated');
                $executed++;
            }
        }

        $this->info("Done. {$executed} rules executed.");
        return 0;
    }

    private function processProductTrigger(AutomationRule $rule, array $actions, string $triggerType): void
    {
        $lastRun = $rule->last_triggered_at ?? now()->subDay();
        $conditions = $rule->conditions ?? [];

        $query = Product::where(function ($q) use ($triggerType, $lastRun) {
            if ($triggerType === 'created') {
                $q->where('created_at', '>=', $lastRun);
            } else {
                $q->where('ai_generated_at', '>=', $lastRun);
            }
        });

        // Apply conditions filter
        if (!empty($conditions['type'])) {
            $query->where('type', $conditions['type']);
        }
        if (!empty($conditions['min_rating'])) {
            $query->where('rating', '>=', (float) $conditions['min_rating']);
        }

        $products = $query->limit(50)->get();

        foreach ($products as $product) {
            $this->executeActions($actions, $product->id);
            $this->info("  → {$rule->name}: {$product->title}");
        }

        $rule->update(['last_triggered_at' => now()]);
    }

    private function executeActions(array $actions, ?int $productId = null): void
    {
        foreach ($actions as $action) {
            match ($action) {
                'generate_content' => BulkGenerateContent::dispatch($productId),
                'generate_seo'     => GenerateSeoMeta::dispatch($productId),
                'full_pipeline'    => GenerateProductContent::dispatch($productId),
                default => $this->warn("  → Unknown action: {$action}"),
            };
        }
    }
}
