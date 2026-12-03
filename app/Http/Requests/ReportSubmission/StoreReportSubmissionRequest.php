<?php

namespace App\Http\Requests\ReportSubmission;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReportSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'report_type_id' => [
                'required',
                'integer',
                Rule::exists('report_types', 'id')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],

            'title' => [
                'required',
                'string',
                'max:255',
            ],

            'reporting_period' => [
                'nullable',
                'string',
                'max:100',
            ],

            'remarks' => [
                'nullable',
                'string',
            ],

            'file' => [
                'required',
                'file',
                'mimes:pdf',
                'max:10240',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'report_type_id.exists' => 'The selected report type is invalid or inactive.',
            'file.required' => 'Please attach the report PDF.',
            'file.mimes' => 'The report must be a PDF file.',
            'file.max' => 'The report PDF must not exceed 10 MB.',
        ];
    }
}
