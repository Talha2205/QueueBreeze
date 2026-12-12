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
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Public web config for the Firebase JS SDK (push opt-in on the patient token page).
    'firebase_web' => [
        'apiKey' => env('VITE_FIREBASE_API_KEY'),
        'authDomain' => env('VITE_FIREBASE_AUTH_DOMAIN'),
        'projectId' => env('VITE_FIREBASE_PROJECT_ID'),
        'messagingSenderId' => env('VITE_FIREBASE_MESSAGING_SENDER_ID'),
        'appId' => env('VITE_FIREBASE_APP_ID'),
        'vapidKey' => env('VITE_FIREBASE_VAPID_KEY'),
    ],

    // SMS through an Android phone running "SMS Gateway for Android" (local server mode).
    'android_sms' => [
        'url' => env('ANDROID_SMS_URL'),       // e.g. http://192.168.1.50:8080
        'username' => env('ANDROID_SMS_USERNAME'),
        'password' => env('ANDROID_SMS_PASSWORD'),
        'driver' => env('SMS_DRIVER', 'log'),  // 'android' or 'log'
        'timeout' => 10,
        // SMS shows as "coming soon" until a real gateway is configured.
        'available' => (bool) env('SMS_AVAILABLE', env('SMS_DRIVER', 'log') === 'android'),
    ],

    // Shared secret for /cron/* endpoints (Vercel Cron sends it as a Bearer token).
    'cron' => [
        'secret' => env('CRON_SECRET'),
    ],

];
