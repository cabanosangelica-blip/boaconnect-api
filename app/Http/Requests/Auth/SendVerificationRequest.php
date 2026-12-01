<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

use App\Enums\VerificationChannel;
use App\Enums\VerificationPurpose;

use App\Models\PrivacyNotice;
use App\Models\PrivacyNoticeAcceptance;
use App\Models\User;

class SendVerificationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $recipient = trim((string) $this->input('recipient'));

        $channel = VerificationChannel::tryFrom(
            (string) $this->input('channel')
        );

        if ($channel === VerificationChannel::EMAIL) {

            $recipient = strtolower($recipient);

        }

        if ($channel === VerificationChannel::SMS) {
            $recipient = preg_replace('/[\s\-()]+/', '', $recipient);

            if (preg_match('/^09\d{9}$/', $recipient)) {
                $recipient = '+63' . substr($recipient, 1);
            } elseif (preg_match('/^9\d{9}$/', $recipient)) {
                $recipient = '+63' . $recipient;
            } elseif (preg_match('/^639\d{9}$/', $recipient)) {
                $recipient = '+' . $recipient;
            }
        }

        $this->merge([
            'recipient' => $recipient,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [

            'recipient' => [

                'required',

                'string',

                'max:255',

            ],

            'channel' => [

                'required',

                Rule::enum(
                    VerificationChannel::class
                ),

            ],

            'purpose' => [

                'required',

                Rule::enum(
                    VerificationPurpose::class
                ),

            ],

            'acceptance_token' => [
                'required_if:purpose,register',
                'nullable',
                'uuid',
            ],

        ];
    }

    /**
     * Configure the validator instance.
     */
    public function after(): array
    {
        return [

            function ($validator) {

                // Stop additional validation if basic validation failed.
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $channel = VerificationChannel::tryFrom(
                    (string) $this->channel
                );

                if (! $channel) {
                    return;
                }

                /*
                |--------------------------------------------------------------------------
                | Recipient Validation
                |--------------------------------------------------------------------------
                */

                if (
                    $channel === VerificationChannel::EMAIL
                    &&
                    ! filter_var(
                        $this->recipient,
                        FILTER_VALIDATE_EMAIL
                    )
                ) {
                    $validator->errors()->add(
                        'recipient',
                        'Please enter a valid email address.'
                    );
                }

                if (
                    $channel === VerificationChannel::SMS
                    &&
                    ! preg_match(
                        '/^\+639\d{9}$/',
                        $this->recipient
                    )
                ) {
                    $validator->errors()->add(
                        'recipient',
                        'Please enter a valid Philippine mobile number.'
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | Privacy Notice Acceptance Validation
                |--------------------------------------------------------------------------
                */

                $purpose = VerificationPurpose::tryFrom(
                    (string) $this->purpose
                );

                if ($purpose !== VerificationPurpose::REGISTER) {
                    return;
                }

                /*
                |--------------------------------------------------------------------------
                | Registration Contact Availability
                |--------------------------------------------------------------------------
                */

                $userQuery = User::withTrashed();

                if ($channel === VerificationChannel::EMAIL) {
                    $userQuery->where('email', $this->recipient);
                } else {
                    $userQuery->where('mobile_number', $this->recipient);
                }

                if ($userQuery->exists()) {
                    $validator->errors()->add(
                        'recipient',
                        'This email address or mobile number is already associated with a BOAConnect account.'
                    );

                    return;
                }

                $notice = PrivacyNotice::query()
                    ->where('is_active', true)
                    ->first();

                if (! $notice) {
                    $validator->errors()->add(
                        'acceptance_token',
                        'Data Privacy Notice is currently unavailable.'
                    );

                    return;
                }

                $acceptance = PrivacyNoticeAcceptance::query()
                    ->where('acceptance_token', $this->acceptance_token)
                    ->where('recipient', $this->recipient)
                    ->where('channel', $channel->value)
                    ->where('privacy_notice_id', $notice->id)
                    ->where('notice_version', $notice->version)
                    ->where(
                        'notice_content_hash',
                        hash('sha256', $notice->content)
                    )
                    ->exists();

                if (! $acceptance) {
                    $validator->errors()->add(
                        'acceptance_token',
                        'Please acknowledge the current Data Privacy Notice before requesting a verification code.'
                    );
                }

                // Check whether the contact already belongs to an account.
                $userQuery = User::withTrashed();

                if ($channel === VerificationChannel::EMAIL) {
                    $userQuery->where('email', $this->recipient);
                } else {
                    $userQuery->where('mobile_number', $this->recipient);
                }

                if ($userQuery->exists()) {
                    $validator->errors()->add(
                        'recipient',
                        'This email address or mobile number is already associated with a BOAConnect account.'
                    );
                }

            },

        ];
    }

    /**
     * Custom validation messages.
     */
    public function messages(): array
    {
        return [

            'recipient.required' => 'Recipient is required.',

            'channel.required' => 'Verification channel is required.',

            'channel.enum' => 'Invalid verification channel.',

            'purpose.required' => 'Verification purpose is required.',

            'purpose.enum' => 'Invalid verification purpose.',

            'acceptance_token.required_if' => 'Please acknowledge the Data Privacy Notice before requesting a verification code.',
            'acceptance_token.uuid' => 'Invalid privacy acknowledgment token.',

        ];
    }

    /**
     * Custom attribute names.
     */
    public function attributes(): array
    {
        return [

            'recipient' => 'email address or mobile number',

        ];
    }
}
