<?php

namespace App\Services\Verification\Drivers;

use RuntimeException;

use App\Enums\VerificationPurpose;
use App\Services\Sms\Factories\SmsGatewayFactory;
use App\Services\Verification\Contracts\VerificationDriver;

class SmsVerificationDriver implements VerificationDriver
{
    public function send(
        string $recipient,
        string $code,
        string $purpose,
    ): void {
        $purpose = VerificationPurpose::from($purpose);

        $expires = config('verification.otp.expires', 15);

        $message = match ($purpose) {
            VerificationPurpose::REGISTER =>
                "Your BOAConnect registration verification code is {$code}. It expires in {$expires} minutes.",

            VerificationPurpose::LOGIN =>
                "Your BOAConnect login verification code is {$code}. It expires in {$expires} minutes.",

            VerificationPurpose::RESET_PASSWORD =>
                "Your BOAConnect password reset code is {$code}. It expires in {$expires} minutes.",

            VerificationPurpose::CHANGE_EMAIL =>
                "Your BOAConnect email change verification code is {$code}. It expires in {$expires} minutes.",

            VerificationPurpose::CHANGE_MOBILE =>
                "Your BOAConnect mobile number verification code is {$code}. It expires in {$expires} minutes.",

            default =>
                "Your BOAConnect verification code is {$code}. It expires in {$expires} minutes.",
        };

        SmsGatewayFactory::make()->send(
            recipient: $this->normalizeRecipient($recipient),
            message: $message,
        );
    }

    /**
     * Normalize Philippine mobile numbers.
     */
    protected function normalizeRecipient(string $recipient): string
    {
        $number = preg_replace('/\D/', '', $recipient);

        if (strlen($number) === 11 && str_starts_with($number, '09')) {
            return '63' . substr($number, 1);
        }

        if (strlen($number) === 10 && str_starts_with($number, '9')) {
            return '63' . $number;
        }

        if (strlen($number) === 12 && str_starts_with($number, '639')) {
            return $number;
        }

        throw new RuntimeException(
            'Invalid Philippine mobile number.'
        );
    }
}
