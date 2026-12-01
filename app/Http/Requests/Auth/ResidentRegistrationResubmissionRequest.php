<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResidentRegistrationResubmissionRequest extends ResidentRegistrationRequest
{
    public function rules(): array
    {
        $rules = parent::rules();

        $user = $this->user();

        $residentId = $user?->resident_id;
        $userId = $user?->id;

        // Resubmission does not require another OTP or password.
        unset(
            $rules['verification_token'],
            $rules['password']
        );

        // Email cannot be changed through resubmission.
        $rules['email_address'] = ['prohibited'];

        // Allow the resident to retain their own existing mobile number.
        $residentMobileRule = Rule::unique('residents', 'mobile_no');
        $userMobileRule = Rule::unique('users', 'mobile_number');

        if ($residentId !== null) {
            $residentMobileRule->ignore($residentId);
        }

        if ($userId !== null) {
            $userMobileRule->ignore($userId);
        }

        $rules['mobile_no'] = [
            'nullable',
            'string',
            'max:20',
            $residentMobileRule,
            $userMobileRule,
        ];

        return $rules;
    }
}
