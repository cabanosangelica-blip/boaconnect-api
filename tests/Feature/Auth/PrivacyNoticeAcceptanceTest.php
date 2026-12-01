<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;

use App\Models\PrivacyNotice;
use App\Models\PrivacyNoticeAcceptance;
use App\Models\VerificationCode;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

class PrivacyNoticeAcceptanceTest extends TestCase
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

    private function createActiveNotice(): PrivacyNotice
    {
        return PrivacyNotice::create([
            'version' => '1.0',
            'title' => 'BOAConnect Data Privacy Notice',
            'content' => 'Test privacy notice content.',
            'effective_at' => now()->toDateString(),
            'is_active' => true,
        ]);
    }

    private function createAcceptance(
        string $recipient = '+639171234567',
        string $channel = 'sms'
    ): PrivacyNoticeAcceptance {

        $notice = PrivacyNotice::query()
            ->where('is_active', true)
            ->first() ?? $this->createActiveNotice();

        return PrivacyNoticeAcceptance::create([
            'privacy_notice_id' => $notice->id,
            'recipient' => $recipient,
            'channel' => $channel,
            'notice_version' => $notice->version,
            'notice_content_hash' => hash(
                'sha256',
                $notice->content
            ),
            'accepted_at' => now(),
        ]);
    }

    private function sendVerification(array $overrides = [])
    {
        return $this->postJson(
            '/api/v1/auth/verification/send',
            array_merge([
                'recipient' => '09171234567',
                'channel' => 'sms',
                'purpose' => 'register',
            ], $overrides)
        );
    }

    public function test_registration_otp_is_rejected_without_privacy_acceptance(): void
    {
        $response = $this->sendVerification();

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'acceptance_token',
            ]);

        $this->assertDatabaseCount('verification_codes', 0);
    }

    public function test_registration_otp_is_rejected_with_invalid_acceptance_token(): void
    {
        $this->createActiveNotice();

        $response = $this->sendVerification([
            'acceptance_token' => '00000000-0000-4000-8000-000000000000',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'acceptance_token',
            ]);

        $this->assertDatabaseCount('verification_codes', 0);
    }

    public function test_registration_otp_is_rejected_when_acceptance_belongs_to_another_recipient(): void
    {
        $this->createActiveNotice();

        $acceptance = $this->createAcceptance(
            recipient: '+639181234567'
        );

        $response = $this->sendVerification([
            'acceptance_token' => $acceptance->acceptance_token,
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'acceptance_token',
            ]);

        $this->assertDatabaseCount('verification_codes', 0);
    }

    public function test_registration_otp_is_rejected_when_acceptance_channel_does_not_match(): void
    {
        $this->createActiveNotice();

        $acceptance = $this->createAcceptance(
            channel: 'email'
        );

        $response = $this->sendVerification([
            'acceptance_token' => $acceptance->acceptance_token,
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'acceptance_token',
            ]);

        $this->assertDatabaseCount('verification_codes', 0);
    }

    public function test_registration_otp_is_rejected_when_notice_content_has_changed(): void
    {
        $notice = $this->createActiveNotice();

        $acceptance = $this->createAcceptance();

        $notice->update([
            'content' => 'Updated privacy notice content.',
        ]);

        $response = $this->sendVerification([
            'acceptance_token' => $acceptance->acceptance_token,
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'acceptance_token',
            ]);

        $this->assertDatabaseCount('verification_codes', 0);
    }

    public function test_registration_otp_is_sent_with_valid_privacy_acceptance(): void
    {
        $this->createActiveNotice();

        $acceptance = $this->createAcceptance();

        $response = $this->sendVerification([
            'acceptance_token' => $acceptance->acceptance_token,
        ]);

        $response
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Verification code sent successfully.',
                'expires_in' => 900,
                'resend_after' => 60,
            ]);

        $this->assertDatabaseHas('verification_codes', [
            'recipient' => '+639171234567',
            'channel' => 'sms',
            'purpose' => 'register',
        ]);
    }

    public function test_registration_otp_can_be_resent_using_the_same_acceptance_token(): void
    {
        $this->createActiveNotice();

        $acceptance = $this->createAcceptance();

        $payload = [
            'acceptance_token' => $acceptance->acceptance_token,
        ];

        $this->sendVerification($payload)
            ->assertOk();

        $this->travel(61)->seconds();

        $this->sendVerification($payload)
            ->assertOk();

        $this->assertDatabaseCount('verification_codes', 1);
    }

    public function test_other_verification_purposes_do_not_require_privacy_acceptance(): void
    {
        $response = $this->sendVerification([
            'purpose' => 'login',
        ]);

        $response
            ->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'Verification code sent successfully.',
            ]);

        $this->assertDatabaseHas('verification_codes', [
            'recipient' => '+639171234567',
            'channel' => 'sms',
            'purpose' => 'login',
        ]);
    }
}
