<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Services\Ai\DeepSeekClient;
use App\Services\Ai\GeminiClient;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class AiSettingsPage extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $slug = 'ai-settings';
    protected static ?string $navigationGroup = 'AI Studio';
    protected static ?int $navigationSort = 5;
    protected static ?string $title = 'AI Settings';
    protected ?string $heading = '';
    protected static string $view = 'filament.pages.ai-settings';

    public ?bool $geminiStatus = null;
    public ?bool $deepseekStatus = null;
    public string $activeProvider = 'gemini';
    public array $geminiKeyStatuses = [];

    // Platform credentials remain editable for local administration.
    public string $twitterApiKey = '';
    public string $twitterApiSecret = '';
    public string $twitterAccessToken = '';
    public string $twitterAccessSecret = '';
    public string $facebookAccessToken = '';
    public string $facebookPageId = '';
    public string $instagramBusinessId = '';
    public string $youtubeClientId = '';
    public string $youtubeClientSecret = '';
    public string $youtubeRefreshToken = '';
    public string $tiktokAccessToken = '';

    public function mount(): void
    {
        $this->activeProvider = Setting::get('AI_PROVIDER', 'gemini');

        // Load platform credentials
        $this->twitterApiKey = Setting::get('TWITTER_API_KEY', '');
        $this->twitterApiSecret = Setting::get('TWITTER_API_SECRET', '');
        $this->twitterAccessToken = Setting::get('TWITTER_ACCESS_TOKEN', '');
        $this->twitterAccessSecret = Setting::get('TWITTER_ACCESS_SECRET', '');
        $this->facebookAccessToken = Setting::get('FACEBOOK_ACCESS_TOKEN', '');
        $this->facebookPageId = Setting::get('FACEBOOK_PAGE_ID', '');
        $this->instagramBusinessId = Setting::get('INSTAGRAM_BUSINESS_ID', '');
        $this->youtubeClientId = Setting::get('YOUTUBE_CLIENT_ID', '');
        $this->youtubeClientSecret = Setting::get('YOUTUBE_CLIENT_SECRET', '');
        $this->youtubeRefreshToken = Setting::get('YOUTUBE_REFRESH_TOKEN', '');
        $this->tiktokAccessToken = Setting::get('TIKTOK_ACCESS_TOKEN', '');
    }

    public function getGeminiKeyCountProperty(): int
    {
        return count($this->geminiKeys());
    }

    /** @return array<int, string> */
    private function geminiKeys(): array
    {
        $keys = config('gemini.api_keys') ?: [config('gemini.api_key')];

        return array_values(array_filter(array_map('trim', (array) $keys)));
    }

    public function testAllGeminiKeys(): void
    {
        $keys = $this->geminiKeys();

        if ($keys === []) {
            Notification::make()->title('No Gemini keys configured')->body('Set GEMINI_API_KEY or GEMINI_API_KEYS in the environment.')->warning()->send();

            return;
        }

        $results = [];

        foreach ($keys as $i => $key) {
            $label = 'Key #'.($i + 1);

            try {
                (new GeminiClient($key))->ping();
                $results[$label] = ['status' => 'ok'];
            } catch (\Throwable $e) {
                $results[$label] = ['status' => 'fail', 'error' => $e->getMessage()];
            }
        }

        $this->geminiKeyStatuses = $results;

        $ok = count(array_filter($results, fn ($r) => $r['status'] === 'ok'));
        $total = count($results);

        Notification::make()
            ->title("{$ok}/{$total} keys working")
            ->body($ok === $total ? 'All keys are active and connected' : ($total - $ok).' key(s) failed')
            ->icon($ok === $total ? 'heroicon-o-check-circle' : 'heroicon-o-exclamation-triangle')
            ->color($ok === $total ? 'success' : 'warning')
            ->send();
    }

    public function testGemini(): void
    {
        if ($this->geminiKeys() === []) {
            Notification::make()->title('No Gemini key configured')->body('Set GEMINI_API_KEY or GEMINI_API_KEYS in the environment.')->warning()->send();

            return;
        }

        try {
            (new GeminiClient())->ping();
            $this->geminiStatus = true;
            Notification::make()->title('Gemini: Connected!')->success()->send();
        } catch (\Throwable $e) {
            $this->geminiStatus = false;
            Notification::make()->title('Gemini: '.$e->getMessage())->danger()->send();
        }
    }

    public function testDeepseek(): void
    {
        $keys = array_filter(config('deepseek.api_keys') ?: [config('deepseek.api_key')]);

        if ($keys === []) {
            Notification::make()->title('No DeepSeek key configured')->body('Set DEEPSEEK_API_KEY in the environment.')->warning()->send();

            return;
        }

        try {
            $ok = (new DeepSeekClient())->ping();
            $this->deepseekStatus = $ok;

            if ($ok) {
                Notification::make()->title('DeepSeek: Connected!')->success()->send();
            } else {
                Notification::make()->title('DeepSeek: Connection failed')->danger()->send();
            }
        } catch (\Throwable $e) {
            $this->deepseekStatus = false;
            Notification::make()->title('DeepSeek: '.$e->getMessage())->danger()->send();
        }
    }

    public function testAll(): void
    {
        $this->testGemini();
        $this->testDeepseek();
    }

    public function testPlatform(string $platform): void
    {
        $registry = \App\Services\Social\Platforms\PlatformRegistry::boot();
        $driver = $registry->get($platform);

        if (! $driver) {
            Notification::make()->title('Unknown platform: '.$platform)->danger()->send();

            return;
        }

        if ($driver->isConfigured()) {
            Notification::make()
                ->title($driver->label().': Configured!')
                ->body('API credentials are present. Ready for publishing.')
                ->success()->send();
        } else {
            Notification::make()
                ->title($driver->label().': Not configured')
                ->body('Missing required API credentials. Check the fields below.')
                ->warning()->send();
        }
    }

    public function savePlatformCredentials(): void
    {
        foreach ([
            'TWITTER_API_KEY' => $this->twitterApiKey, 'TWITTER_API_SECRET' => $this->twitterApiSecret,
            'TWITTER_ACCESS_TOKEN' => $this->twitterAccessToken, 'TWITTER_ACCESS_SECRET' => $this->twitterAccessSecret,
            'FACEBOOK_ACCESS_TOKEN' => $this->facebookAccessToken, 'FACEBOOK_PAGE_ID' => $this->facebookPageId,
            'INSTAGRAM_BUSINESS_ID' => $this->instagramBusinessId,
            'YOUTUBE_CLIENT_ID' => $this->youtubeClientId, 'YOUTUBE_CLIENT_SECRET' => $this->youtubeClientSecret,
            'YOUTUBE_REFRESH_TOKEN' => $this->youtubeRefreshToken, 'TIKTOK_ACCESS_TOKEN' => $this->tiktokAccessToken,
        ] as $key => $value) {
            if (! empty(trim((string) $value))) {
                Setting::set($key, trim((string) $value));
            }
        }

        Notification::make()->title('Platform credentials saved!')->success()->send();
    }

    public function setActive(string $provider): void
    {
        $this->activeProvider = $provider;
        Setting::set('AI_PROVIDER', $provider);
        Notification::make()->title("Active provider: {$provider}")->success()->send();
    }
}
