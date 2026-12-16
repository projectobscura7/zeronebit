<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * AI provider keys are environment-managed. Remove the legacy plaintext
     * copies and their test metadata from the settings table.
     */
    public function up(): void
    {
        DB::table('settings')->whereIn('key', [
            'GEMINI_API_KEY',
            'GEMINI_API_KEYS',
            'DEEPSEEK_API_KEY',
            'DEEPSEEK_API_KEYS',
            'GEMINI_KEY_STATUSES',
        ])->delete();
    }

    public function down(): void
    {
        // Irreversible by design: never write API keys back into the settings table.
    }
};
