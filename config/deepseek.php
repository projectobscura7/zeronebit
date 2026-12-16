<?php

return [
    'api_key' => env('DEEPSEEK_API_KEY'),
    'api_keys' => array_values(array_filter(array_map('trim', explode(',', env('DEEPSEEK_API_KEYS', ''))))),
    'chat_model' => env('DEEPSEEK_CHAT_MODEL', 'deepseek-chat'),
    'reasoner_model' => env('DEEPSEEK_REASONER_MODEL', 'deepseek-reasoner'),
    'base_url' => env('DEEPSEEK_BASE_URL', 'https://api.deepseek.com/v1'),
    'timeout' => 120,
    'max_tokens' => 8192,
    'temperature' => 0.7,
    'batch_cap' => 10,
    'retry_attempts' => 3,
    'retry_delay_ms' => 1000,
    'token_tracking' => true,
    'budget_cap_usd' => (float) env('DEEPSEEK_BUDGET_CAP', 0),
    'budget_alert_email' => env('DEEPSEEK_BUDGET_ALERT_EMAIL'),
];
