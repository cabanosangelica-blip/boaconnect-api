<?php

namespace App\Services\Sms\Contracts;

interface SmsGateway
{
    public function send(
        string $recipient,
        string $message
    ): void;
}
