<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default SMS Provider
    |--------------------------------------------------------------------------
    */

    'default' => env('SMS_PROVIDER', 'philsms'),

    /*
    |--------------------------------------------------------------------------
    | SMS Providers
    |--------------------------------------------------------------------------
    */

    'providers' => [

        'philsms' => [
            'base_url' => env(
                'PHILSMS_BASE_URL',
                'https://app.philsms.com/api/v3'
            ),
            'token' => env('PHILSMS_API_TOKEN'),
            'sender_id' => env('PHILSMS_SENDER_ID'),
        ],

        'unisms' => [
            'base_url' => env(
                'UNISMS_BASE_URL',
                'https://unismsapi.com/api'
            ),
            'api_key' => env('UNISMS_API_KEY'),
            'sender_id' => env('UNISMS_SENDER_ID'),
        ],

    ],

];
