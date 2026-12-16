<?php

namespace App\Services\Ai;

class AiManager
{
    private string $active;

    public function __construct()
    {
        $this->active = config('gemini.active_provider', 'gemini');
    }

    public function use(string $provider): self
    {
        $this->active = $provider;
        return $this;
    }

    public function active(): string
    {
        return $this->active;
    }

    public function ping(): bool
    {
        return match ($this->active) {
            'deepseek' => (new DeepSeekClient)->ping(),
            default => (new GeminiClient)->ping(),
        };
    }

    public function client(): GeminiClient|DeepSeekClient
    {
        return match ($this->active) {
            'deepseek' => new DeepSeekClient,
            default => new GeminiClient,
        };
    }

    /**
     * Quick test: test BOTH providers and return status array.
     */
    public function testAll(): array
    {
        $results = [];
        foreach (['gemini', 'deepseek'] as $provider) {
            try {
                $this->use($provider);
                $results[$provider] = $this->ping() ? 'connected' : 'failed';
            } catch (\Throwable $e) {
                $results[$provider] = 'error: ' . $e->getMessage();
            }
        }
        return $results;
    }
}
