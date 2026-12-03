<?php

namespace App\Http\Requests\ReportType;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use App\Http\Requests\BaseIndexRequest;

class ReportTypeIndexRequest extends BaseIndexRequest
{
    protected function defaultSort(): string
    {
        return 'report_type';
    }

    protected function sortableColumns(): array
    {
        return [

            'report_type',

        ];
    }
}
