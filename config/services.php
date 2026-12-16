<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'pokeapi' => [
        'base_url' => env('POKEAPI_BASE_URL', 'https://pokeapi.co/api/v2/'),
        'timeout' => 8,
        'connect_timeout' => 3,
        'retries' => 2,
        'retry_sleep_ms' => 200,
        // After a failed request, skip PokéAPI this long and serve saved copies instead. It has to outlast
        // a whole retry cycle (3 attempts x the timeout), or a server that stalls is probed again at once.
        'circuit_seconds' => 30,
        'ttl' => 60 * 60 * 24,
        'stale_ttl' => 60 * 60 * 24 * 30,
    ],

];
