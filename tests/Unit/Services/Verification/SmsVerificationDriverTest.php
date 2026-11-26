<?php

namespace Tests\Unit\Services\Verification;

use Tests\TestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\Request;
use App\Services\Verification\Drivers\SmsVerificationDriver;

class SmsVerificationDriverTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'sms.default' => 'philsms',
            'sms.providers.philsms.base_url' => 'https://app.philsms.com/api/v3',
            'sms.providers.philsms.token' => 'test-api-token',
            'sms.providers.philsms.sender_id' => 'BOACONNECT',
            'verification.otp.expires' => 15,
        ]);

        Http::fake([
            '*' => Http::response([
                'status' => 'success',
            ], 200),
        ]);
    }

    public function test_it_sends_registration_otp_via_sms(): void
    {
        app(SmsVerificationDriver::class)->send(
            recipient: '09171234567',
            code: '123456',
            purpose: 'register',
        );

        Http::assertSent(function (Request $request) {
            return $request['recipient'] === '639171234567'
                && $request['message'] ===
                    'Your BOAConnect registration verification code is 123456. It expires in 15 minutes.';
        });
    }

    public function test_it_sends_login_otp_via_sms(): void
    {
        app(SmsVerificationDriver::class)->send(
            recipient: '9171234567',
            code: '654321',
            purpose: 'login',
        );

        Http::assertSent(function (Request $request) {
            return $request['recipient'] === '639171234567'
                && $request['message'] ===
                    'Your BOAConnect login verification code is 654321. It expires in 15 minutes.';
        });
    }

    public function test_it_accepts_international_philippine_mobile_number(): void
    {
        app(SmsVerificationDriver::class)->send(
            recipient: '639171234567',
            code: '123456',
            purpose: 'register',
        );

        Http::assertSent(function (Request $request) {
            return $request['recipient'] === '639171234567';
        });
    }

    public function test_it_rejects_invalid_mobile_number(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage(
            'Invalid Philippine mobile number.'
        );

        app(SmsVerificationDriver::class)->send(
            recipient: '12345',
            code: '123456',
            purpose: 'register',
        );
    }
}
