<?php

namespace Tests\Unit\Services\Sms;

use Tests\TestCase;
use RuntimeException;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\Request;
use App\Services\Sms\Drivers\PhilSmsGateway;

class PhilSmsGatewayTest extends TestCase
{
    public function test_it_sends_sms_through_philsms(): void
    {
        config([
            'sms.providers.philsms.base_url' => 'https://app.philsms.com/api/v3',
            'sms.providers.philsms.token' => 'test-api-token',
            'sms.providers.philsms.sender_id' => 'BOACONNECT',
        ]);

        Http::fake([
            '*' => Http::response([
                'status' => 'success',
            ], 200),
        ]);

        app(PhilSmsGateway::class)->send(
            '639171234567',
            'Your BOAConnect verification code is 123456.'
        );

        Http::assertSent(function (Request $request) {
            return $request->method() === 'POST'
                && $request->url() === 'https://app.philsms.com/api/v3/sms/send'
                && $request->hasHeader('Authorization', 'Bearer test-api-token')
                && $request['recipient'] === '639171234567'
                && $request['sender_id'] === 'BOACONNECT'
                && $request['type'] === 'plain'
                && $request['message'] === 'Your BOAConnect verification code is 123456.';
        });
    }

    public function test_it_rejects_missing_api_token(): void
    {
        config([
            'sms.providers.philsms.token' => null,
            'sms.providers.philsms.sender_id' => 'BOACONNECT',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('PhilSMS API token is not configured.');

        app(PhilSmsGateway::class)->send(
            '639171234567',
            'Test message'
        );
    }

    public function test_it_rejects_missing_sender_id(): void
    {
        config([
            'sms.providers.philsms.token' => 'test-api-token',
            'sms.providers.philsms.sender_id' => null,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('PhilSMS Sender ID is not configured.');

        app(PhilSmsGateway::class)->send(
            '639171234567',
            'Test message'
        );
    }

    public function test_it_handles_philsms_api_failure(): void
    {
        config([
            'sms.providers.philsms.token' => 'test-api-token',
            'sms.providers.philsms.sender_id' => 'BOACONNECT',
        ]);

        Http::fake([
            '*' => Http::response([
                'message' => 'Unauthorized',
            ], 401),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('PhilSMS delivery failed. HTTP status: 401');

        app(PhilSmsGateway::class)->send(
            '639171234567',
            'Test message'
        );
    }
}
