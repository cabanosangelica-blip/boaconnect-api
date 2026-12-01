<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

use App\Enums\VerificationChannel;

class ResidentContactUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $contactType = $this->input('contact_type');
        $contact = trim((string) $this->input('requested_contact'));

        if ($contactType === 'email') {
            $contact = strtolower($contact);
        }

        if ($contactType === 'mobile') {
            $contact = preg_replace('/[\s\-()]+/', '', $contact);

            if (preg_match('/^09\d{9}$/', $contact)) {
                $contact = '+63' . substr($contact, 1);
            } elseif (preg_match('/^9\d{9}$/', $contact)) {
                $contact = '+63' . $contact;
            } elseif (preg_match('/^639\d{9}$/', $contact)) {
                $contact = '+' . $contact;
            }
        }

        $this->merge([
            'requested_contact' => $contact,
        ]);
    }

    public function rules(): array
    {
        return [
            'verification_token' => [
                'required',
                'uuid',
            ],

            'contact_verification_token' => [
                'required',
                'uuid',
            ],

            'contact_type' => [
                'required',
                Rule::in(['email', 'mobile']),
            ],

            'requested_contact' => [
                'required',
                'string',
                'max:255',
            ],

            'barangay_id' => [
                'required',
                'integer',
                'exists:barangays,id',
            ],

            'household_no' => [
                'required',
                'string',
                'max:50',
            ],

            'first_name' => [
                'required',
                'string',
                'max:150',
            ],

            'middle_name' => [
                'nullable',
                'string',
                'max:150',
            ],

            'last_name' => [
                'required',
                'string',
                'max:150',
            ],

            'ext_name' => [
                'nullable',
                'string',
                'max:50',
            ],

            'date_of_birth' => [
                'required',
                'date',
                'before_or_equal:today',
            ],

            'sex' => [
                'required',
                'in:male,female',
            ],
        ];
    }

    public function after(): array
    {
        return [
            function ($validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if (
                    $this->contact_type === 'email' &&
                    ! filter_var($this->requested_contact, FILTER_VALIDATE_EMAIL)
                ) {
                    $validator->errors()->add(
                        'requested_contact',
                        'Please enter a valid email address.'
                    );
                }

                if (
                    $this->contact_type === 'mobile' &&
                    ! preg_match('/^\+639\d{9}$/', $this->requested_contact)
                ) {
                    $validator->errors()->add(
                        'requested_contact',
                        'Please enter a valid Philippine mobile number.'
                    );
                }
            },
        ];
    }
}
