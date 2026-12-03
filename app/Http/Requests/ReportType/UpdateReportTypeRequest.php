<?php

namespace App\Http\Requests\ReportType;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReportTypeRequest extends FormRequest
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
        $report_type = $this->route('report_type');

        return [
            'report_type' => [

                'required',

                'string',

                'max:150',

                Rule::unique('report_types')
                    ->ignore($report_type),

            ],

            'is_active' => [

                'boolean',

            ],
        ];
    }
}
