<?php

namespace App\Http\Requests\Announcement;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreAnnouncementRequest extends FormRequest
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
            'barangay_id' => [
                'nullable',
                'integer',
                'exists:barangays,id',
            ],

            'title' => [
                'required',
                'string',
                'max:255',
            ],

            'content' => [
                'required',
                'string',
            ],

            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],

            'attachment' => [
                'nullable',
                'file',
                'mimes:pdf',
                'max:10240',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'barangay_id.exists' => 'The selected barangay does not exist.',
            'image.image' => 'The announcement image must be a valid image.',
            'image.mimes' => 'The image must be JPG, JPEG, PNG, or WEBP.',
            'image.max' => 'The image must not exceed 5 MB.',
            'attachment.mimes' => 'The announcement attachment must be a PDF.',
            'attachment.max' => 'The PDF attachment must not exceed 10 MB.',
        ];
    }
}
