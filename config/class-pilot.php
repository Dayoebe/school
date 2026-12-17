<?php

$provider = env('CLASS_PILOT_PROVIDER', 'gemini');

return [
    'enabled' => env('CLASS_PILOT_ENABLED', false),
    'provider' => $provider,
    'fallback_enabled' => env('CLASS_PILOT_FALLBACK_ENABLED', false),
    'providers' => [
        'gemini' => [
            'api_key' => env('GEMINI_API_KEY'),
            'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
            'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        ],
        'groq' => [
            'api_key' => env('GROQ_API_KEY'),
            'model' => env('GROQ_MODEL', 'openai/gpt-oss-20b'),
            'base_url' => env('GROQ_BASE_URL', 'https://api.groq.com/openai/v1'),
        ],
        'openrouter' => [
            'api_key' => env('OPENROUTER_API_KEY'),
            'model' => env('OPENROUTER_MODEL'),
            'base_url' => env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'),
        ],
    ],
    'model' => $provider === 'groq'
        ? env('GROQ_MODEL', 'openai/gpt-oss-20b')
        : env('GEMINI_MODEL', 'gemini-2.5-flash'),
    'api_key' => $provider === 'groq' ? env('GROQ_API_KEY') : env('GEMINI_API_KEY'),
    'base_url' => $provider === 'groq'
        ? env('GROQ_BASE_URL', 'https://api.groq.com/openai/v1')
        : env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
    'timeout' => (int) env('CLASS_PILOT_TIMEOUT', 30),
    'retries' => (int) env('CLASS_PILOT_RETRIES', 1),
    'daily_requests_per_user' => (int) env('CLASS_PILOT_DAILY_REQUESTS', 40),
    'max_context_characters' => (int) env('CLASS_PILOT_MAX_CONTEXT_CHARACTERS', 12000),
    'conversation_retention_days' => (int) env('CLASS_PILOT_RETENTION_DAYS', 90),
];
