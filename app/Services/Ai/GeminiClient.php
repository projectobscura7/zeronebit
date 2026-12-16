<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;

class GeminiClient
{
    const API_BASE = 'https://generativelanguage.googleapis.com/v1beta/models/';

    private array $apiKeys;
    private array $models;

    public function __construct(?string $apiKey = null)
    {
        if ($apiKey) {
            $this->apiKeys = [trim($apiKey)];
        } else {
            $configured = (array) config('gemini.api_keys', []);
            $primary = config('gemini.api_key');

            if ($primary) {
                array_unshift($configured, $primary);
            }

            $this->apiKeys = array_values(array_unique(array_filter(array_map('trim', $configured))));
        }
        $this->models = config('gemini.models', ['gemini-2.5-flash']);
    }

    public function ping(): bool
    {
        $url = 'https://generativelanguage.googleapis.com/v1beta/models?key=' . rawurlencode($this->apiKeys[0] ?? '');
        $response = Http::timeout(15)->withoutVerifying()->get($url);
        if ($response->successful()) return true;
        $msg = $response->json('error.message') ?? "HTTP {$response->status()}";
        throw new \RuntimeException($response->status() === 400 || $response->status() === 403
            ? "Invalid API key: {$msg}" : "Gemini API error (HTTP {$response->status()}): {$msg}");
    }

    public function generate(string $type, string $description): array
    {
        set_time_limit(120);
        $promptFn = __DIR__ . '/../../Ai/Prompts/cpa-prompts.php';
        if (!function_exists('cpa_get_prompt') && file_exists($promptFn)) {
            require_once $promptFn;
        }
        $systemPrompt = function_exists('cpa_get_prompt') ? cpa_get_prompt($type)
            : (function_exists('cpa_get_quick_prompt') ? cpa_get_quick_prompt($type) : null);
        if (!$systemPrompt) throw new \RuntimeException("Unknown type: {$type}");

        return $this->generateRaw($systemPrompt . "\n\nUser request: " . $description);
    }

    public function generateJson(string $systemPrompt, string $userPrompt, array $schema = []): array
    {
        set_time_limit(120);
        return $this->generateRaw($systemPrompt . "\n\n" . $userPrompt);
    }

    /** Plain-text chat — no JSON mode, returns string. */
    public function chat(string $prompt): string
    {
        set_time_limit(60);
        $lastError = '';
        foreach ($this->apiKeys as $key) {
            foreach ($this->models as $model) {
                try {
                    $url = self::API_BASE . rawurlencode($model) . ':generateContent?key=' . rawurlencode($key);
                    $response = Http::timeout(60)
                        ->withHeaders(['Content-Type' => 'application/json'])
                        ->withoutVerifying()
                        ->post($url, [
                            'contents' => [['parts' => [['text' => $prompt]]]],
                            'generationConfig' => [
                                'temperature' => 0.9,
                                'maxOutputTokens' => 16384,
                            ],
                        ]);
                    if ($response->successful()) {
                        return $response->json('candidates.0.content.parts.0.text') ?? '';
                    }
                    $lastError = "HTTP {$response->status()}";
                    if (preg_match('/429|503|quota|RESOURCE_EXHAUSTED|404|NOT_FOUND/i', $lastError)) continue;
                    throw new \RuntimeException($lastError);
                } catch (\RuntimeException $e) {
                    $msg = $e->getMessage();
                    if (preg_match('/429|503|quota|RESOURCE_EXHAUSTED|404|NOT_FOUND/i', $msg)) { $lastError = $msg; continue; }
                    throw $e;
                }
            }
        }
        throw new \RuntimeException("Chat failed. Last error: {$lastError}");
    }

    /**
     * Analyze an image using Gemini Vision for alt text, tags, and classification.
     */
    public function analyzeImage(string $imageUrl, string $task = 'alt_text'): ?array
    {
        $prompts = [
            'alt_text' => 'You are an SEO expert. Write a concise, descriptive alt text (5-15 words) for this image. It will be used on a photography review website. Return ONLY the alt text string, no quotes, no explanation.',
            'tags' => 'Classify this image into 2-4 categories from this list: product_shot, lifestyle, outdoor, studio, closeup, comparison, chart, infographic, banner, other. Return ONLY comma-separated tags, no explanation. Example: "product_shot, studio"',
            'match' => 'This is a product image from a photography gear website. Identify the type of gear shown: camera, lens, accessory, or other. If you can identify a brand or model, include it. Return JSON: {"type":"","brand":"","model":"","confidence":"high/medium/low"}',
        ];
        $prompt = $prompts[$task] ?? $prompts['alt_text'];
        $prompt .= "\n\nImage URL: {$imageUrl}";

        $lastError = '';
        foreach ($this->apiKeys as $key) {
            foreach ($this->models as $model) {
                try {
                    $url = self::API_BASE . rawurlencode($model) . ':generateContent?key=' . rawurlencode($key);
                    $response = \Illuminate\Support\Facades\Http::timeout(45)
                        ->withHeaders(['Content-Type' => 'application/json'])
                        ->withoutVerifying()
                        ->post($url, [
                            'contents' => [['parts' => [['text' => $prompt]]]],
                            'generationConfig' => ['temperature' => 0.3, 'maxOutputTokens' => 256],
                        ]);
                    if ($response->successful()) {
                        $text = $response->json('candidates.0.content.parts.0.text') ?? '';
                        return $this->parseVisionResult($text, $task);
                    }
                    $lastError = "HTTP {$response->status()}";
                    if (preg_match('/429|503|quota|RESOURCE_EXHAUSTED/i', $lastError)) continue;
                } catch (\Throwable $e) {
                    $msg = $e->getMessage();
                    if (preg_match('/429|503|quota|RESOURCE_EXHAUSTED/i', $msg)) { $lastError = $msg; continue; }
                }
            }
        }
        return null;
    }

    private function parseVisionResult(string $text, string $task): array
    {
        $text = trim($text);
        // Strip markdown code fences if present
        if (preg_match('/```(?:json)?\s*([\s\S]*?)\s*```/i', $text, $m)) {
            $text = trim($m[1]);
        }
        return match($task) {
            'alt_text' => ['alt_text' => $text],
            'tags' => ['tags' => array_map('trim', explode(',', $text))],
            'match' => json_decode($text, true) ?: ['type' => '', 'brand' => '', 'model' => '', 'confidence' => 'low'],
            default => ['result' => $text],
        };
    }

    /**
     * Multimodal Vision JSON generation from an image file or remote URL.
     */
    public function generateWithImage(string $prompt, string $imageSource, string $mimeType = 'image/jpeg'): array
    {
        set_time_limit(120);
        $base64 = null;

        if (is_file($imageSource)) {
            $detected = @mime_content_type($imageSource);
            if ($detected) {
                $mimeType = $detected;
            }
            $base64 = base64_encode((string) file_get_contents($imageSource));
        } elseif (preg_match('/^https?:\/\//i', $imageSource)) {
            try {
                $imgResp = Http::timeout(20)->withoutVerifying()->get($imageSource);
                if ($imgResp->successful()) {
                    $ct = $imgResp->header('Content-Type');
                    if ($ct && str_starts_with($ct, 'image/')) {
                        $mimeType = explode(';', $ct)[0];
                    }
                    $base64 = base64_encode($imgResp->body());
                }
            } catch (\Throwable) {
                // fallback to text prompt with image URL
            }
        }

        $parts = [['text' => $prompt]];
        if ($base64) {
            $parts[] = [
                'inline_data' => [
                    'mime_type' => $mimeType,
                    'data' => $base64,
                ],
            ];
        } else {
            $parts[0]['text'] .= "\n\nImage reference: {$imageSource}";
        }

        $lastError = '';
        foreach ($this->apiKeys as $key) {
            foreach ($this->models as $model) {
                try {
                    $url = self::API_BASE . rawurlencode($model) . ':generateContent?key=' . rawurlencode($key);
                    $response = Http::timeout(120)
                        ->withHeaders(['Content-Type' => 'application/json'])
                        ->withoutVerifying()
                        ->post($url, [
                            'contents' => [['parts' => $parts]],
                            'generationConfig' => [
                                'temperature' => 0.5,
                                'maxOutputTokens' => 16384,
                                'responseMimeType' => 'application/json',
                            ],
                        ]);

                    if ($response->successful()) {
                        $text = $response->json('candidates.0.content.parts.0.text') ?? '';
                        if ($text) {
                            return $this->parseJson($text);
                        }
                    }
                    $lastError = "HTTP {$response->status()}";
                } catch (\Throwable $e) {
                    $lastError = $e->getMessage();
                }
            }
        }

        throw new \RuntimeException("Vision generation failed. Last error: {$lastError}");
    }

    public function generateRaw(string $prompt): array
    {
        set_time_limit(120);
        $lastError = '';
        foreach ($this->apiKeys as $key) {
            foreach ($this->models as $model) {
                try {
                    return $this->callModel($model, $prompt, $key);
                } catch (\RuntimeException $e) {
                    $msg = $e->getMessage();
                    if (preg_match('/429|503|quota|RESOURCE_EXHAUSTED|404|NOT_FOUND|UNAVAILABLE|overload|blocked|SAFETY|RECITATION/i', $msg)) {
                        $lastError = $msg;
                        continue;
                    }
                    throw $e;
                }
            }
        }
        throw new \RuntimeException("All Gemini models exhausted. Last error: {$lastError}");
    }

    private function callModel(string $model, string $prompt, string $apiKey): array
    {
        $url = self::API_BASE . rawurlencode($model) . ':generateContent?key=' . rawurlencode($apiKey);

        $response = Http::timeout(120)
            ->withHeaders(['Content-Type' => 'application/json'])
            ->withoutVerifying()
            ->post($url, [
                'contents' => [['parts' => [['text' => $prompt]]]],
                'generationConfig' => [
                    'temperature' => config('gemini.temperature', 0.7),
                    'maxOutputTokens' => config('gemini.max_output_tokens', 32768),
                    'responseMimeType' => 'application/json',
                ],
            ]);

        if (!$response->successful()) {
            throw new \RuntimeException("HTTP {$response->status()}: " . $response->body());
        }

        $envelope = $response->json();
        $text = $envelope['candidates'][0]['content']['parts'][0]['text'] ?? '';
        if (!$text) {
            throw new \RuntimeException("Empty response from {$model}");
        }

        return $this->parseJson($text);
    }

    private function parseJson(string $text): array
    {
        $text = trim($text);

        // Remove markdown code fences
        if (preg_match('/```(?:json)?\s*([\s\S]*?)\s*```/i', $text, $m)) {
            $text = trim($m[1]);
        }

        // Find JSON start
        if (preg_match('/[{\[]/', $text, $pm, PREG_OFFSET_CAPTURE)) {
            $text = substr($text, $pm[0][1]);
        }

        // Try direct decode first (fast path for valid JSON)
        $out = json_decode($text, true);
        if ($out !== null) return $out;

        // --- Repair truncated JSON ---

        // Clip to last valid closing brace/bracket (skip anything inside strings)
        $inString = false; $escaped = false;
        $lastValidClose = 0;
        for ($i = 0, $len = strlen($text); $i < $len; $i++) {
            if ($escaped) { $escaped = false; continue; }
            if ($text[$i] === '\\') { $escaped = true; continue; }
            if ($text[$i] === '"') { $inString = !$inString; continue; }
            if (!$inString && ($text[$i] === '}' || $text[$i] === ']')) {
                $lastValidClose = $i;
            }
        }
        if ($lastValidClose > 0) {
            $text = substr($text, 0, $lastValidClose + 1);
        }

        // Count open vs closed braces/brackets (only outside strings)
        $openBraces = 0; $openBrackets = 0;
        $inString = false; $escaped = false;
        for ($i = 0, $len = strlen($text); $i < $len; $i++) {
            if ($escaped) { $escaped = false; continue; }
            if ($text[$i] === '\\') { $escaped = true; continue; }
            if ($text[$i] === '"') { $inString = !$inString; continue; }
            if ($inString) continue;
            if ($text[$i] === '{') $openBraces++;
            if ($text[$i] === '}') $openBraces--;
            if ($text[$i] === '[') $openBrackets++;
            if ($text[$i] === ']') $openBrackets--;
        }

        // Close any unclosed string
        if ($inString) $text .= '"';

        // Close open structures
        $text .= str_repeat(']', max(0, $openBrackets));
        $text .= str_repeat('}', max(0, $openBraces));

        // Strip control characters (literal newlines, tabs, etc. — always invalid in JSON)
        $text = preg_replace('/[\x00-\x1F\x7F]/', ' ', $text) ?: $text;

        $out = json_decode($text, true);
        if ($out !== null) return $out;

        // Last resort: salvage metadata by dropping broken content field
        // Match from "content": up to end of string (greedy, handles embedded quotes)
        $salvaged = preg_replace('/"content"\s*:\s*".*$/s', '"content": ""', $text);
        if ($salvaged && $salvaged !== $text) {
            // Re-close braces that were inside the removed content
            $open = substr_count($salvaged, '{') - substr_count($salvaged, '}');
            $salvaged .= str_repeat('}', max(0, $open));
            $out = json_decode($salvaged, true);
            if ($out !== null) return $out;
        }

        throw new \RuntimeException('Could not parse JSON: ' . json_last_error_msg() . ' | First 200: ' . substr($text, 0, 200));
    }
}
