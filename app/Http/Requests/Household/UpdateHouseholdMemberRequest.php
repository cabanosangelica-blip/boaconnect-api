<?php

namespace App\Http\Requests\Household;

class UpdateHouseholdMemberRequest extends StoreHouseholdMemberRequest
{
    public function authorize(): bool
    {
        return true;
    }
}
