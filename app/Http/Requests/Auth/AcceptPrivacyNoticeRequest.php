<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

use App\Enums\VerificationChannel;

class AcceptPrivacyNoticeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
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
                Rule::enum(VerificationChannel::class),
            ],

            'accepted' => [
                'required',
                'accepted',
            ],
        ];
    }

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

    public function after(): array
    {
        return [
            function ($validator) {
                $channel = VerificationChannel::tryFrom(
                    (string) $this->input('channel')
                );

                if (! $channel) {
                    return;
                }

                if (
                    $channel === VerificationChannel::EMAIL &&
                    ! filter_var($this->recipient, FILTER_VALIDATE_EMAIL)
                ) {
                    $validator->errors()->add(
                        'recipient',
                        'Please enter a valid email address.'
                    );
                }

                if (
                    $channel === VerificationChannel::SMS &&
                    ! preg_match('/^\+639\d{9}$/', $this->recipient)
                ) {
                    $validator->errors()->add(
                        'recipient',
                        'Please enter a valid Philippine mobile number.'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'recipient.required' => 'Recipient is required.',
            'channel.required' => 'Verification channel is required.',
            'channel.enum' => 'Invalid verification channel.',
            'accepted.required' => 'You must acknowledge the Data Privacy Notice.',
            'accepted.accepted' => 'You must acknowledge the Data Privacy Notice.',
        ];
    }

    public function attributes(): array
    {
        return [
            'recipient' => 'email address or mobile number',
        ];
    }
}
