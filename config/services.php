<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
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
    'wol' => [
        'broadcast_address' => env('WOL_BROADCAST_ADDRESS', ''),
        'port' => env('WOL_PORT', 9),
    ],
    'bemfa' => [
        'uid' => env('BEMFA_UID', ''),
        'mqtt_host' => env('BEMFA_MQTT_HOST', ''),
        'mqtt_port' => env('BEMFA_MQTT_PORT', 1883),
        'use_ssl' => env('BEMFA_USE_SSL', false),
        'reconnect_delay' => env('BEMFA_RECONNECT_DELAY', 5),
        'max_reconnect_attempts' => env('BEMFA_MAX_RECONNECT_ATTEMPTS', 5),
        'reconnect_backoff' => env('BEMFA_RECONNECT_BACKOFF', 2),
    ]

];
