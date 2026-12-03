<?php

namespace App\Http\Requests\ReportSubmission;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewReportSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'action' => [
                'required',
                'string',
                Rule::in(['accepted', 'returned']),
            ],

            'remarks' => [
                Rule::requiredIf(
                    fn () => $this->input('action') === 'returned'
                ),
                'nullable',
                'string',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'action.in' => 'The review action must be accepted or returned.',
            'remarks.required' => 'Please provide remarks when returning a report.',
        ];
    }
}
