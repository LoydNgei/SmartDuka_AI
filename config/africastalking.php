<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Africa's Talking API Credentials
    |--------------------------------------------------------------------------
    |
    | Configure your Africa's Talking account credentials here.
    | Get your credentials at: https://account.africastalking.com/
    |
    */
    'username' => env('AT_USERNAME', 'sandbox'),
    'api_key' => env('AT_API_KEY'),

    /*
    |--------------------------------------------------------------------------
    | SMS Configuration
    |--------------------------------------------------------------------------
    |
    | Shortcode or sender ID for outgoing SMS messages.
    |
    */
    'shortcode' => env('AT_SHORTCODE'),
    'sender_id' => env('AT_SENDER_ID'),

    /*
    |--------------------------------------------------------------------------
    | Environment
    |--------------------------------------------------------------------------
    |
    | Set to 'sandbox' for testing or 'production' for live.
    |
    */
    'environment' => env('AT_ENV', 'sandbox'),

    /*
    |--------------------------------------------------------------------------
    | API Base URLs
    |--------------------------------------------------------------------------
    */
    'base_url' => [
        'sandbox' => 'https://api.sandbox.africastalking.com/version1',
        'production' => 'https://api.africastalking.com/version1',
    ],
];
