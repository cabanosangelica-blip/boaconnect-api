<?php

namespace App\Http\Requests\ReportSubmission;

use Illuminate\Foundation\Http\FormRequest;

class ResubmitReportSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'mimes:pdf',
                'max:10240',
            ],

            'remarks' => [
                'nullable',
                'string',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Please attach the corrected report PDF.',
            'file.mimes' => 'The report must be a PDF file.',
            'file.max' => 'The report PDF must not exceed 10 MB.',
        ];
    }
}
