<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;

class DeepSeekClient
{
    private array $keys;
    private int $keyIndex = 0;
    private array $usage = [];

    public function __construct()
    {
        $keys = config('deepseek.api_keys') ?: [config('deepseek.api_key')];
        $this->keys = array_values(array_unique(array_filter(array_map('trim', (array) $keys))));
    }

    public function generate(string $systemPrompt, string $userPrompt, array $options = []): string
    {
        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt],
        ];

        return $this->chat($messages, $options);
    }

    public function generateJson(string $systemPrompt, string $userPrompt, array $schema = [], array $options = []): array
    {
        $jsonHint = "\n\nYou MUST respond with valid JSON only. No markdown, no explanations.";
        $response = $this->generate($systemPrompt . $jsonHint, $userPrompt, $options);

        try {
            $repaired = app(JsonRepairService::class)->repair($response);
            return json_decode($repaired, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \RuntimeException('AI response is not valid JSON: ' . $e->getMessage() . "\nRaw: " . substr($response, 0, 500));
        }
    }

    public function chat(array $messages, array $options = []): string
    {
        $model = $options['model'] ?? config('deepseek.chat_model');
        $temperature = $options['temperature'] ?? config('deepseek.temperature');
        $maxTokens = $options['max_tokens'] ?? config('deepseek.max_tokens');

        $response = $this->send('chat/completions', [
            'model' => $model,
            'messages' => $messages,
            'temperature' => $temperature,
            'max_tokens' => $maxTokens,
        ]);

        $this->trackUsage($model, $response);

        return $response['choices'][0]['message']['content'] ?? '';
    }

    public function getEmbeddings(string $text): array
    {
        $response = $this->send('embeddings', [
            'model' => 'deepseek-chat',
            'input' => $text,
        ]);

        return $response['data'][0]['embedding'] ?? [];
    }

    public function ping(): bool
    {
        try {
            $this->send('chat/completions', [
                'model' => config('deepseek.chat_model', 'deepseek-chat'),
                'messages' => [['role' => 'user', 'content' => 'ping']],
                'max_tokens' => 1,
            ]);
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    public function getUsage(): array
    {
        return $this->usage;
    }

    public function getEstimatedCost(): float
    {
        $inputCost = 0.14 / 1_000_000;  // $0.14 per 1M input tokens
        $outputCost = 0.28 / 1_000_000; // $0.28 per 1M output tokens

        $total = 0;
        foreach ($this->usage as $u) {
            $total += ($u['prompt_tokens'] ?? 0) * $inputCost;
            $total += ($u['completion_tokens'] ?? 0) * $outputCost;
        }
        return round($total, 4);
    }

    private function send(string $endpoint, array $data = [], string $method = 'POST'): array
    {
        $key = $this->getNextKey();
        $url = config('deepseek.base_url') . '/' . ltrim($endpoint, '/');
        $attempts = config('deepseek.retry_attempts', 3);

        for ($i = 0; $i < $attempts; $i++) {
            try {
                $http = Http::withToken($key)
                    ->timeout(config('deepseek.timeout', 120))
                    ->connectTimeout(30)
                    ->withoutVerifying();

                $response = $method === 'GET'
                    ? $http->get($url)
                    : $http->post($url, $data);

                if ($response->successful()) {
                    return $response->json();
                }

                if (in_array($response->status(), [429, 503])) {
                    usleep(config('deepseek.retry_delay_ms', 1000) * 1000 * ($i + 1));
                    $this->rotateKey();
                    continue;
                }

                throw new \RuntimeException("DeepSeek API error [{$response->status()}]: " . $response->body());
            } catch (ConnectionException $e) {
                if ($i === $attempts - 1) throw $e;
                usleep(500000 * ($i + 1));
            }
        }

        throw new \RuntimeException('DeepSeek API: all retry attempts failed');
    }

    private function getNextKey(): string
    {
        if (empty($this->keys)) {
            throw new \RuntimeException('No DeepSeek API keys configured. Set DEEPSEEK_API_KEY in .env');
        }
        return $this->keys[$this->keyIndex % count($this->keys)];
    }

    private function rotateKey(): void
    {
        $this->keyIndex++;
    }

    private function trackUsage(string $model, array $response): void
    {
        if (!config('deepseek.token_tracking', true)) return;

        $this->usage[] = [
            'model' => $model,
            'prompt_tokens' => $response['usage']['prompt_tokens'] ?? 0,
            'completion_tokens' => $response['usage']['completion_tokens'] ?? 0,
            'total_tokens' => $response['usage']['total_tokens'] ?? 0,
            'timestamp' => now(),
        ];

        if (config('deepseek.budget_cap_usd') > 0 && $this->getEstimatedCost() > config('deepseek.budget_cap_usd')) {
            \Illuminate\Support\Facades\Log::warning('DeepSeek budget cap exceeded', [
                'cost' => $this->getEstimatedCost(),
                'cap' => config('deepseek.budget_cap_usd'),
            ]);
        }
    }
}
