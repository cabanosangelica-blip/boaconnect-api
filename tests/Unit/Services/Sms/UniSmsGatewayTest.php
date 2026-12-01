<?php

namespace Tests\Unit\Services\Sms;

use Tests\TestCase;
use RuntimeException;
use Illuminate\Support\Facades\Http;

use App\Services\Sms\Drivers\UniSmsGateway;

class UniSmsGatewayTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'sms.providers.unisms.base_url' => 'https://unismsapi.com/api',
            'sms.providers.unisms.api_key' => 'test-api-key',
            'sms.providers.unisms.sender_id' => 'TEST',
        ]);
    }

    public function test_it_sends_sms_using_unisms(): void
    {
        Http::fake([
            'unismsapi.com/api/sms' => Http::response([
                'message' => [
                    'id' => 'test-message-id',
                    'status' => 'pending',
                ],
            ], 201),
        ]);

        app(UniSmsGateway::class)->send(
            '639171234567',
            'Your BOAConnect verification code is 123456.'
        );

        Http::assertSent(function ($request) {
            return $request->url() === 'https://unismsapi.com/api/sms'
                && $request->method() === 'POST'
                && $request->hasHeader('Authorization')
                && $request['recipient'] === '639171234567'
                && $request['sender_id'] === 'TEST'
                && $request['content'] === 'Your BOAConnect verification code is 123456.';
        });
    }

    public function test_it_rejects_missing_api_key(): void
    {
        config(['sms.providers.unisms.api_key' => null]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'UniSMS API key is not configured.'
        );

        app(UniSmsGateway::class)->send(
            '639171234567',
            'Test message'
        );
    }

    public function test_it_rejects_missing_sender_id(): void
    {
        config(['sms.providers.unisms.sender_id' => null]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'UniSMS Sender ID is not configured.'
        );

        app(UniSmsGateway::class)->send(
            '639171234567',
            'Test message'
        );
    }

    public function test_it_handles_api_failure(): void
    {
        Http::fake([
            'unismsapi.com/api/sms' => Http::response([
                'message' => 'Unauthorized',
            ], 401),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'UniSMS delivery request failed. HTTP status: 401'
        );

        app(UniSmsGateway::class)->send(
            '639171234567',
            'Test message'
        );
    }
}
