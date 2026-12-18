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

    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
        'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        'timeout' => (int) env('GEMINI_TIMEOUT', 30),
    ],

    // Admin discovery tool (php artisan scholarships:discover + the "Discovered drafts" page).
    // Off unless DISCOVERY_ENABLED=true, so it stays hidden until the team wants to use it.
    'discovery' => [
        'enabled' => (bool) env('DISCOVERY_ENABLED', false),
    ],

    // Supabase Realtime Postgres Changes (live page updates). The publishable (anon) key is public
    // by design and RLS keeps it from reading data. The JWT secret is server-only: Laravel signs
    // short-lived "authenticated" tokens with it (App\Services\SupabaseRealtimeToken).
    'supabase' => [
        'url' => env('SUPABASE_URL'),
        'publishable_key' => env('SUPABASE_PUBLISHABLE_KEY'),
        'jwt_secret' => env('SUPABASE_JWT_SECRET'),
        'jwt_kid' => env('SUPABASE_JWT_KID'),
        'token_ttl' => (int) env('SUPABASE_REALTIME_TOKEN_TTL', 3600),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
