<?php

namespace App\Http\Requests\DocumentLogo;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreDocumentLogoRequest extends FormRequest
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
        $isSuperAdministrator = $this->user()
            ?->hasRole('Super Administrator');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'file' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            'position' => [
                $isSuperAdministrator ? 'required' : 'prohibited',
                'nullable',
                'in:left,right',
            ],

            'barangay_id' => [
                $isSuperAdministrator ? 'nullable' : 'prohibited',
                'required_if:position,left',
                'nullable',
                'integer',
                'exists:barangays,id',
            ],
        ];
    }
}
