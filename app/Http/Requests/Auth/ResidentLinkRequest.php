<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ResidentLinkRequest extends FormRequest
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

            /*
            |--------------------------------------------------------------------------
            | Verification
            |--------------------------------------------------------------------------
            */

            'verification_token' => [
                'required',
                'uuid',
            ],

            /*
            |--------------------------------------------------------------------------
            | Resident Identity
            |--------------------------------------------------------------------------
            */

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

            /*
            |--------------------------------------------------------------------------
            | Account Password
            |--------------------------------------------------------------------------
            */

            'password' => [
                'required',
                'confirmed',
                Password::defaults(),
            ],

        ];
    }
}
