<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Http;

/**
 * HTTP client for the Python CrewAI agent system (FastAPI server).
 * Bridges Laravel to the Python multi-agent orchestration layer.
 */
class AgentClient
{
    private string $baseUrl;
    private int $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim(env('AGENT_API_URL', 'http://127.0.0.1:8000'), '/');
        $this->timeout = (int) env('AGENT_API_TIMEOUT', 300);
    }

    /** Check if the agent service is reachable. */
    public function isHealthy(): bool
    {
        try {
            $resp = Http::timeout(5)->get("{$this->baseUrl}/api/agents/health");
            return $resp->successful() && ($resp->json('status') === 'healthy');
        } catch (\Throwable) {
            return false;
        }
    }

    /** Get service health info. */
    public function health(): array
    {
        return $this->get('/api/agents/health') ?? ['status' => 'unreachable'];
    }

    /** Generate a product review via the content writer agent. */
    public function generateContent(string $type, string $name, string $brand = '',
                                     string $specs = '', string $profile = 'standard',
                                     string $format = 'auto'): array
    {
        return $this->post('/api/agents/generate-content', [
            'type' => $type,
            'name' => $name,
            'brand' => $brand,
            'specs' => $specs,
            'profile' => $profile,
            'format' => $format,
        ]) ?? [];
    }

    /** Generate images via the image creator agent. */
    public function generateImages(string $prompt, string $style = 'product-shot',
                                    int $count = 4, ?int $productId = null): array
    {
        return $this->post('/api/agents/generate-image', [
            'prompt' => $prompt,
            'style' => $style,
            'count' => $count,
            'product_id' => $productId,
        ]) ?? [];
    }

    /** Produce a video via the video producer agent. */
    public function generateVideo(int $productId, array $platforms = ['youtube'],
                                   bool $voiceover = true, bool $captions = true): array
    {
        return $this->post('/api/agents/generate-video', [
            'product_id' => $productId,
            'platforms' => array_map(fn($p) => ['youtube' => 'youtube', 'reel' => 'reel',
                'ig-post' => 'ig-post', 'tiktok' => 'tiktok', 'facebook' => 'facebook'][$p] ?? $p, $platforms),
            'include_voiceover' => $voiceover,
            'include_captions' => $captions,
        ]) ?? [];
    }

    /** Publish to social media via the social publisher agent. */
    public function publishSocial(int $productId, array $platforms,
                                   ?string $content = null, ?string $scheduleAt = null): array
    {
        return $this->post('/api/agents/publish-social', [
            'product_id' => $productId,
            'platforms' => $platforms,
            'content' => $content,
            'schedule_at' => $scheduleAt,
        ]) ?? [];
    }

    /** Run the full content → image → video → publish pipeline. */
    public function fullPipeline(string $type, string $name, string $brand = '',
                                  string $specs = '', array $platforms = [],
                                  bool $images = true, bool $videos = true,
                                  bool $publish = false): array
    {
        return $this->post('/api/agents/full-pipeline', [
            'type' => $type,
            'name' => $name,
            'brand' => $brand,
            'specs' => $specs,
            'platforms' => $platforms,
            'generate_images' => $images,
            'generate_videos' => $videos,
            'publish' => $publish,
        ]) ?? [];
    }

    /** Check task progress. */
    public function taskStatus(string $taskId): array
    {
        return $this->get("/api/agents/status/{$taskId}") ?? [];
    }

    // ─── HTTP Helpers ──────────────────────────────────────────────────────

    private function get(string $path): ?array
    {
        try {
            $resp = Http::timeout($this->timeout)
                ->withoutVerifying()
                ->get("{$this->baseUrl}{$path}");
            return $resp->successful() ? $resp->json() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function post(string $path, array $data): ?array
    {
        try {
            $resp = Http::timeout($this->timeout)
                ->withoutVerifying()
                ->post("{$this->baseUrl}{$path}", $data);
            return $resp->successful() ? $resp->json() : ['error' => "HTTP {$resp->status()}", 'body' => $resp->body()];
        } catch (\Throwable $e) {
            return ['error' => $e->getMessage()];
        }
    }
}
