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

    // Turns a customer's coordinates into an address at checkout.
    // The public OpenStreetMap server allows about one request per second
    // and asks every app to identify itself in the user agent.
    'geocoder' => [
        'url' => env('GEOCODER_URL', 'https://nominatim.openstreetmap.org/reverse'),
        'user_agent' => env('GEOCODER_USER_AGENT', 'laravel-shop-checkout/1.0'),
    ],

    // ABA PayWay, for KHQR payments. The sandbox sends you the id and key:
    // https://sandbox.payway.com.kh/register-sandbox/
    'payway' => [
        'url' => env('PAYWAY_URL', 'https://checkout-sandbox.payway.com.kh'),
        'merchant_id' => env('PAYWAY_MERCHANT_ID'),
        'api_key' => env('PAYWAY_API_KEY'),
        // Public https address of /payway/callback, if PayWay may call us.
        'callback_url' => env('PAYWAY_CALLBACK_URL'),
        // Pretend to be ABA, to try the scan without an account. Never in production.
        'simulate' => (bool) env('PAYWAY_SIMULATE', false),
    ],

    // Protects /cron/payments, for hosts where the scheduler cannot keep running.
    'cron' => [
        'secret' => env('CRON_SECRET'),
    ],

    // Customer login. Make the keys at https://console.cloud.google.com/apis/credentials
    // and allow the redirect address: your site followed by /auth/google/callback
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => '/auth/google/callback',
    ],

    // Customer login. In Telegram open @BotFather, choose your bot, then Login Widget,
    // and allow your site and your site followed by /auth/telegram/callback
    'telegram' => [
        'client_id' => env('TELEGRAM_CLIENT_ID'),
        'client_secret' => env('TELEGRAM_CLIENT_SECRET'),
        'redirect' => '/auth/telegram/callback',
    ],

    // The bot that sends login codes to people on a phone. Connect it with: php artisan telegram:connect
    'telegram_bot' => [
        'username' => env('TELEGRAM_BOT_USERNAME'),
        // Proves that a message really comes from Telegram.
        'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
        // For that command, and on the live site for the new order alerts.
        'token' => env('TELEGRAM_BOT_TOKEN'),
        // Where the bot sends new orders, separated by commas. Write /chatid to the bot to get yours.
        'admin_chats' => env('TELEGRAM_ADMIN_CHAT_IDS'),
    ],

    // Not used now: App\Services\Sms\PlasGate can send login codes by SMS. The keys and the sender name come from https://cloud.plasgate.com
    'plasgate' => [
        'url' => env('PLASGATE_URL', 'https://cloudapi.plasgate.com'),
        'private_key' => env('PLASGATE_PRIVATE_KEY'),
        'secret' => env('PLASGATE_SECRET_KEY'),
        // At most 11 characters, and PlasGate must have approved it.
        'sender' => env('PLASGATE_SENDER'),
    ],

    // Login codes sent to the customer's Telegram. Copy the token at https://gateway.telegram.org
    'telegram_gateway' => [
        'url' => env('TELEGRAM_GATEWAY_URL', 'https://gatewayapi.telegram.org'),
        'token' => env('TELEGRAM_GATEWAY_TOKEN'),
    ],

    // A made-up phone that always gets the same login code and no message.
    // Only works on a developer's computer (APP_ENV=local) and in tests.
    'fake_phone' => [
        'number' => env('FAKE_PHONE_NUMBER'),
        'code' => env('FAKE_PHONE_CODE'),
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
