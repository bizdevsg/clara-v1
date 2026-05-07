<?php

return [
    'defaults' => [
        'model' => env('AI_DEFAULT_MODEL', 'gpt-4o-mini'),
        'system_prompt' => env(
            'AI_SYSTEM_PROMPT',
            'You draft concise, context-aware WhatsApp reply suggestions. Reply with plain text only.',
        ),
        'temperature' => (float) env('AI_TEMPERATURE', 0.7),
        'max_tokens' => (int) env('AI_MAX_TOKENS', 300),
    ],

    'rate_limit' => [
        'per_minute' => (int) env('EXTENSION_API_RATE_LIMIT', 30),
    ],
];
