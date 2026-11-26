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

    ],

];
