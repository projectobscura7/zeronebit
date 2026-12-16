<?php

return [
    'api_key' => env('GEMINI_API_KEY'),
    'api_keys' => array_values(array_filter(array_map('trim', explode(',', env('GEMINI_API_KEYS', ''))))),
    'active_provider' => env('AI_PROVIDER', 'gemini'),
    'models' => ['gemini-2.5-flash', 'gemini-2.0-flash-lite', 'gemini-flash-lite-latest'],
    'base_url' => 'https://generativelanguage.googleapis.com/v1beta/models/',
    'timeout' => 120,
    'temperature' => 0.7,
    'max_output_tokens' => 32768,
];
