<?php

namespace App\Services\Sms\Factories;

use InvalidArgumentException;

use App\Services\Sms\Contracts\SmsGateway;
use App\Services\Sms\Drivers\PhilSmsGateway;

class SmsGatewayFactory
{
    public static function make(): SmsGateway
    {
        return match (config('sms.default')) {

            'philsms' => app(PhilSmsGateway::class),

            default => throw new InvalidArgumentException(
                'Unsupported SMS provider: ' . config('sms.default')
            ),

        };
    }
}
