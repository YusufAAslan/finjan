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

    // Subject must be a mailto: or https: URL. The private key is server-only.
    'webpush' => [
        'vapid' => [
            'subject' => env('WEBPUSH_VAPID_SUBJECT'),
            'public_key' => env('WEBPUSH_VAPID_PUBLIC_KEY'),
            'private_key' => env('WEBPUSH_VAPID_PRIVATE_KEY'),
        ],
        // Endpoints are browser-supplied URLs the server POSTs to: only known push services.
        // A host matches exactly or as a subdomain.
        'allowed_hosts' => [
            'fcm.googleapis.com',
            'push.services.mozilla.com',
            'notify.windows.com',
            'push.apple.com',
        ],
        'ttl' => 86400,
    ],

    // "Ask Finjan" menu assistant (app/AI), using Groq's OpenAI-compatible API.
    'groq' => [
        'key' => env('GROQ_API_KEY', ''),
        'model' => env('GROQ_MODEL', 'openai/gpt-oss-120b'),
    ],

    // "The Cup's Secret" (app/AI/CupReader), using prepaid Hostinger AI Router credits.
    'hostinger_ai' => [
        'key' => env('HOSTINGER_AI_KEY', ''),
        'model' => env('HOSTINGER_AI_MODEL', 'gpt-6-luna'),
        // Total credits ever spent on cup readings, not per month. Raise it to continue.
        'cup_credit_limit' => env('CUP_READING_CREDIT_LIMIT', 50),
    ],

];
