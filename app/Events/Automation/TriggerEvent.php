<?php

namespace App\Events\Automation;

use Illuminate\Foundation\Events\Dispatchable;

class TriggerEvent
{
    use Dispatchable;

    public function __construct(
        public string $eventName,
        public array $payload = [],
    ) {}
}
