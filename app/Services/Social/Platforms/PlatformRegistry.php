<?php

namespace App\Services\Social\Platforms;

class PlatformRegistry
{
    private array $drivers = [];

    public function register(PlatformDriver $driver): void
    {
        $this->drivers[$driver->name()] = $driver;
    }

    public function get(string $name): ?PlatformDriver
    {
        return $this->drivers[$name] ?? null;
    }

    public function all(): array
    {
        return $this->drivers;
    }

    public function configured(): array
    {
        return array_filter($this->drivers, fn(PlatformDriver $d) => $d->isConfigured());
    }

    public function names(): array
    {
        return array_keys($this->drivers);
    }

    /** Boot all drivers from config */
    public static function boot(): self
    {
        $registry = new self;
        $registry->register(new TwitterDriver);
        $registry->register(new FacebookDriver);
        $registry->register(new InstagramDriver);
        $registry->register(new YouTubeDriver);
        $registry->register(new TikTokDriver);
        return $registry;
    }
}
