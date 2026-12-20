<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Usage Ledger
    |--------------------------------------------------------------------------
    |
    | When enabled, every laravel/ai call (agents, images, audio, embeddings,
    | transcriptions) and every video generation is written to the usage
    | table together with its cost and the billable model it belongs to.
    |
    */

    'usage' => [
        'enabled' => env('AI_PLUS_USAGE_ENABLED', true),
        'connection' => env('AI_PLUS_DB_CONNECTION'),
        'table' => 'ai_usage',
    ],

    /*
    |--------------------------------------------------------------------------
    | Pricing
    |--------------------------------------------------------------------------
    |
    | Prices are in USD. Keys are "provider:model", "model" or "provider:*".
    | Token rates are per 1 million tokens. Prices change often, so the
    | package ships no default prices: copy them from your provider's
    | pricing page and keep them up to date.
    |
    | Supported rates:
    |   input, output, cache_read, cache_write   per 1M tokens
    |   per_image                                 per generated image
    |   per_second                                float, or [resolution => float]
    |   per_minute                                per minute of audio
    |   per_1k_characters                         per 1,000 characters
    |
    | "unknown" decides what happens when a call has no price:
    |   allow - record the call with a null cost
    |   deny  - refuse video generation that cannot be estimated
    |
    */

    'pricing' => [
        'unknown' => env('AI_PLUS_UNKNOWN_PRICE', 'allow'),

        'models' => [
            // 'openai:gpt-5-mini' => ['input' => 0.25, 'output' => 2.00, 'cache_read' => 0.025],
            // 'fal:fal-ai/bytedance/seedance/v1/pro/fast/text-to-video' => [
            //     'per_second' => ['480p' => 0.0, '720p' => 0.0, '1080p' => 0.0],
            // ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Budgets
    |--------------------------------------------------------------------------
    |
    | The default spend limit in USD for each billable model within the
    | period. Null means unlimited. A billable model can set its own limit
    | by implementing Digitlimit\AiPlus\Contracts\HasAiBudget.
    |
    | Supported periods: day, week, month, year, lifetime.
    |
    */

    'budget' => [
        'default_limit' => env('AI_PLUS_DEFAULT_BUDGET'),
        'period' => env('AI_PLUS_BUDGET_PERIOD', 'month'),
        'lock_seconds' => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | Video Generation
    |--------------------------------------------------------------------------
    */

    'video' => [
        'default' => env('AI_PLUS_VIDEO_PROVIDER', 'fal'),

        'providers' => [
            'fal' => [
                'driver' => 'fal',
                'key' => env('FAL_KEY'),
                'url' => env('FAL_QUEUE_URL', 'https://queue.fal.run'),
                'model' => env('FAL_VIDEO_MODEL', 'fal-ai/bytedance/seedance/v1/pro/fast/text-to-video'),
                'timeout' => 30,
            ],
        ],

        'polling' => [
            'interval' => 5,
            'max_attempts' => 120,
        ],

        'queue' => [
            'connection' => env('AI_PLUS_VIDEO_QUEUE_CONNECTION'),
            'name' => env('AI_PLUS_VIDEO_QUEUE'),
        ],
    ],

];
