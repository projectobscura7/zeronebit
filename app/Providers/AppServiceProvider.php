<?php

namespace App\Providers;

use App\ViewComposers\HeaderComposer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // AI provider keys are environment-managed. Only the non-secret
        // provider selection remains in the settings table; the environment
        // default is used when the database is unavailable.
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('settings')) {
                config(['gemini.active_provider' => \App\Models\Setting::get('AI_PROVIDER') ?: config('gemini.active_provider', 'gemini')]);
            }
        } catch (\Throwable) {
            // Keep the environment fallback during DB-less build/console runs.
        }

        // Header/Footer navigation data — dedicated composer
        View::composer(['layouts.app', 'layouts.guest'], HeaderComposer::class);
    }
}
