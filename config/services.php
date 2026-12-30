<?php

return [
    'stripe' => [
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect_uri' => env('GOOGLE_REDIRECT_URI'),
    ],
    'firebase' => [
        'apiKey' => env('FIREBASE_API_KEY', 'AIzaSyBtQ-9K41K-W44OSIWYEGZVOMQTu-V7ODs'),
        'authDomain' => env('FIREBASE_AUTH_DOMAIN', 'altitude-a1355.firebaseapp.com'),
        'projectId' => env('FIREBASE_PROJECT_ID', 'altitude-a1355'),
        'storageBucket' => env('FIREBASE_STORAGE_BUCKET', 'altitude-a1355.firebasestorage.app'),
        'messagingSenderId' => env('FIREBASE_MESSAGING_SENDER_ID', '251265840302'),
        'appId' => env('FIREBASE_APP_ID', '1:251265840302:web:d8ea9a7557f9bd7549293f'),
        'measurementId' => env('FIREBASE_MEASUREMENT_ID', 'G-4NH94GHHJ7'),
    ],
    'recaptcha' => [
        'site_key' => env('RECAPTCHA_SITE_KEY'),
        'secret_key' => env('RECAPTCHA_SECRET_KEY'),
    ],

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

    'dataforseo' => [
        'login' => env('DATAFORSEO_LOGIN'),
        'password' => env('DATAFORSEO_PASSWORD'),
        'verify' => filter_var(env('DATAFORSEO_VERIFY_SSL', true), FILTER_VALIDATE_BOOLEAN),
    ],

    'domain_metrics' => [
        'host' => env('RAPIDAPI_DOMAIN_METRICS_HOST', 'domain-metrics-check.p.rapidapi.com'),
        'key' => env('RAPIDAPI_DOMAIN_METRICS_KEY'),
        'keys' => array_values(array_unique(array_filter(array_map(
            'trim',
            explode(',', (string) env('RAPIDAPI_DOMAIN_METRICS_KEYS', '')),
        )))),
        'verify' => filter_var(env('RAPIDAPI_DOMAIN_METRICS_VERIFY_SSL', true), FILTER_VALIDATE_BOOLEAN),
        'timeout' => (int) env('RAPIDAPI_DOMAIN_METRICS_TIMEOUT', 15),
        'daily_limit' => max(1, (int) env('RAPIDAPI_DOMAIN_METRICS_DAILY_LIMIT', 15)),
        'visible_limit' => max(1, (int) env('RAPIDAPI_DOMAIN_METRICS_VISIBLE_LIMIT', 5)),
        'ttl_days' => max(1, (int) env('RAPIDAPI_DOMAIN_METRICS_TTL_DAYS', 30)),
        'on_demand' => filter_var(env('RAPIDAPI_DOMAIN_METRICS_ON_DEMAND', true), FILTER_VALIDATE_BOOLEAN),
    ],

    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-4-6'),
        'version' => env('ANTHROPIC_VERSION', '2023-06-01'),
        'timeout' => (int) env('ANTHROPIC_TIMEOUT', 90),
    ],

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

];
