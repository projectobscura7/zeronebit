<?php

namespace App\Models;

use App\Jobs\Ai\BulkGenerateContent;
use App\Jobs\Ai\GenerateProductContent;
use App\Jobs\Ai\GenerateSeoMeta;
use Illuminate\Database\Eloquent\Model;

class AutomationRule extends Model
{
    protected $table = 'automation_rules';

    protected $fillable = [
        'name', 'trigger_event', 'conditions', 'actions', 'enabled', 'last_triggered_at',
    ];

    protected $casts = [
        'conditions' => 'array',
        'actions' => 'array',
        'enabled' => 'boolean',
        'last_triggered_at' => 'datetime',
    ];

    public static function matchAndFire(string $event, array $payload = []): void
    {
        $rules = static::where('trigger_event', $event)->where('enabled', true)->get();
        foreach ($rules as $rule) {
            if ($rule->conditionsMatch($payload)) {
                $rule->execute($payload);
                $rule->update(['last_triggered_at' => now()]);
            }
        }
    }

    public function conditionsMatch(array $payload): bool
    {
        if (empty($this->conditions)) return true;
        foreach ($this->conditions as $key => $expected) {
            $actual = data_get($payload, $key);
            if ($actual != $expected) return false;
        }
        return true;
    }

    public function execute(array $payload): void
    {
        $productId = $payload['product_id'] ?? null;
        if (!$productId) return;

        foreach ($this->actions ?? [] as $action) {
            match ($action) {
                'generate_content' => BulkGenerateContent::dispatch($productId),
                'generate_seo'     => GenerateSeoMeta::dispatch($productId),
                'full_pipeline'    => GenerateProductContent::dispatch($productId),
                default => null,
            };
        }
    }
}
