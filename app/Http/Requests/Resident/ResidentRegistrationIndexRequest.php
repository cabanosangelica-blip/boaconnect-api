<?php

namespace App\Http\Requests\Resident;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use App\Http\Requests\BaseIndexRequest;

class ResidentRegistrationIndexRequest extends BaseIndexRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),

            'status' => [
                'nullable',
                'in:pending,approved,rejected',
            ],

        ];
    }

    protected function defaultSort(): string
    {
        return 'last_name';
    }

    protected function sortableColumns(): array
    {
        return [
            'last_name',
            'first_name',
        ];
    }
}
