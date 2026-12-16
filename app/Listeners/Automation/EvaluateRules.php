<?php

namespace App\Listeners\Automation;

use App\Events\Automation\TriggerEvent;
use App\Models\AutomationRule;
use App\Models\Product;
use App\Services\Seo\AiMetaGenerator;

class EvaluateRules
{
    public function handle(TriggerEvent $event): void
    {
        // Auto-generate SEO for new content (async, non-blocking)
        if ($event->eventName === 'product.content_generated' && !empty($event->payload['product_id'])) {
            \App\Jobs\Seo\AutoGenerateSeo::dispatch($event->payload['product_id']);
        }

        // Evaluate automation rules
        AutomationRule::matchAndFire($event->eventName, $event->payload);
    }
}
