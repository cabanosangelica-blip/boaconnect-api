<?php

namespace Tests\Feature\Services\Verification;

use Tests\TestCase;
use App\Models\VerificationCode;
use App\Enums\VerificationChannel;
use App\Enums\VerificationPurpose;
use App\Enums\VerificationResult;
use App\Services\Verification\VerificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Client\Request;

class VerificationServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'verification.otp.length' => 6,
            'verification.otp.expires' => 15,
            'verification.otp.max_attempts' => 5,
            'verification.otp.resend_after' => 60,

            'sms.default' => 'philsms',
            'sms.providers.philsms.base_url' => 'https://app.philsms.com/api/v3',
            'sms.providers.philsms.token' => 'test-api-token',
            'sms.providers.philsms.sender_id' => 'BOACONNECT',
        ]);

        Http::fake([
            '*' => Http::response([
                'status' => 'success',
            ], 200),
        ]);
    }

    public function test_it_creates_and_sends_sms_verification_code(): void
    {
        $recipient = '639171234567';

        $service = app(VerificationService::class);

        $verification = $service->send(
            recipient: $recipient,
            channel: VerificationChannel::SMS,
            purpose: VerificationPurpose::REGISTER,
        );

        $this->assertDatabaseHas('verification_codes', [
            'id' => $verification->id,
            'recipient' => $recipient,
            'channel' => 'sms',
            'purpose' => VerificationPurpose::REGISTER->value,
        ]);

        $this->assertTrue(
            Hash::check(
                $this->extractOtpFromSms(),
                $verification->code
            )
        );

        $this->assertEquals(
            0,
            $verification->attempts
        );

        $this->assertNotNull($verification->expires_at);

        Http::assertSent(function (Request $request) use ($recipient) {
            return $request['recipient'] === $recipient
                && str_contains(
                    $request['message'],
                    'BOAConnect registration verification code'
                );
        });
    }

    public function test_it_verifies_a_correct_sms_otp(): void
    {
        $recipient = '639171234567';

        $service = app(VerificationService::class);

        $service->send(
            recipient: $recipient,
            channel: VerificationChannel::SMS,
            purpose: VerificationPurpose::REGISTER,
        );

        $code = $this->extractOtpFromSms();

        $response = $service->verify(
            recipient: $recipient,
            purpose: VerificationPurpose::REGISTER,
            code: $code,
        );

        $this->assertTrue($response->success);
        $this->assertNotNull($response->verification);
        $this->assertNotNull($response->verification->verified_at);
        $this->assertNotNull($response->verification->verification_token);

        $this->assertDatabaseHas('verification_codes', [
            'recipient' => $recipient,
            'verified_at' => $response->verification->verified_at,
        ]);
    }

    public function test_it_rejects_an_incorrect_otp(): void
    {
        $recipient = '639171234567';

        $service = app(VerificationService::class);

        $service->send(
            recipient: $recipient,
            channel: VerificationChannel::SMS,
            purpose: VerificationPurpose::REGISTER,
        );

        $response = $service->verify(
            recipient: $recipient,
            purpose: VerificationPurpose::REGISTER,
            code: '000000',
        );

        $this->assertFalse($response->success);

        $this->assertEquals(
            VerificationResult::INVALID_CODE->message(),
            $response->message
        );

        $this->assertDatabaseHas('verification_codes', [
            'recipient' => $recipient,
            'attempts' => 1,
        ]);
    }

    public function test_it_rejects_an_expired_otp(): void
    {
        $recipient = '639171234567';

        $service = app(VerificationService::class);

        $service->send(
            recipient: $recipient,
            channel: VerificationChannel::SMS,
            purpose: VerificationPurpose::REGISTER,
        );

        $this->travel(16)->minutes();

        $response = $service->verify(
            recipient: $recipient,
            purpose: VerificationPurpose::REGISTER,
            code: '123456',
        );

        $this->assertFalse($response->success);

        $this->assertEquals(
            VerificationResult::EXPIRED->message(),
            $response->message
        );
    }

    public function test_it_enforces_maximum_verification_attempts(): void
    {
        $recipient = '639171234567';

        $service = app(VerificationService::class);

        $service->send(
            recipient: $recipient,
            channel: VerificationChannel::SMS,
            purpose: VerificationPurpose::REGISTER,
        );

        for ($i = 0; $i < 5; $i++) {
            $service->verify(
                recipient: $recipient,
                purpose: VerificationPurpose::REGISTER,
                code: '000000',
            );
        }

        $response = $service->verify(
            recipient: $recipient,
            purpose: VerificationPurpose::REGISTER,
            code: '123456',
        );

        $this->assertFalse($response->success);

        $this->assertEquals(
            VerificationResult::MAX_ATTEMPTS->message(),
            $response->message
        );

        $this->assertDatabaseHas('verification_codes', [
            'recipient' => $recipient,
            'attempts' => 5,
        ]);
    }

    public function test_it_allows_resending_after_resend_interval(): void
    {
        $recipient = '639171234567';

        $service = app(VerificationService::class);

        $service->send(
            recipient: $recipient,
            channel: VerificationChannel::SMS,
            purpose: VerificationPurpose::REGISTER,
        );

        $this->assertFalse(
            $service->canResend(
                $recipient,
                VerificationPurpose::REGISTER
            )
        );

        $this->travel(61)->seconds();

        $this->assertTrue(
            $service->canResend(
                $recipient,
                VerificationPurpose::REGISTER
            )
        );
    }

    public function test_it_invalidates_previous_unverified_codes_when_resending(): void
    {
        $recipient = '639171234567';

        $service = app(VerificationService::class);

        $first = $service->send(
            recipient: $recipient,
            channel: VerificationChannel::SMS,
            purpose: VerificationPurpose::REGISTER,
        );

        $this->travel(61)->seconds();

        $second = $service->send(
            recipient: $recipient,
            channel: VerificationChannel::SMS,
            purpose: VerificationPurpose::REGISTER,
        );

        $this->assertDatabaseMissing('verification_codes', [
            'id' => $first->id,
        ]);

        $this->assertDatabaseHas('verification_codes', [
            'id' => $second->id,
            'recipient' => $recipient,
        ]);
    }

    private function extractOtpFromSms(): string
    {
        $requests = Http::recorded();

        $request = $requests->first();

        $this->assertNotNull($request);

        preg_match(
            '/verification code is (\d{6})/',
            $request[0]['message'],
            $matches
        );

        $this->assertArrayHasKey(1, $matches);

        return $matches[1];
    }
}
