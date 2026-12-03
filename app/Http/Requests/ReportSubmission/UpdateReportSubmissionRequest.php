<?php

namespace App\Http\Requests\ReportSubmission;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReportSubmissionRequest extends FormRequest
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

            'file' => [
                'nullable',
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
}
