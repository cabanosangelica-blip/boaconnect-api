<?php

namespace App\Http\Requests\Household;

use App\Enums\HouseholdRelationship;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHouseholdMemberRequest extends FormRequest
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
            'type_of_resident' => ['required'],

            'philsys_card_no' => ['nullable', 'string', 'max:25'],

            'last_name' => ['required', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'ext_name' => ['nullable', 'string', 'max:20'],

            'date_of_birth' => ['required', 'date'],
            'place_of_birth' => ['required', 'string', 'max:255'],
            'res_mother_upon_birth' => ['nullable', 'string', 'max:255'],

            'sex' => ['required'],
            'gender' => ['nullable'],
            'gender_other' => [
                Rule::requiredIf($this->gender === 'others'),
                'nullable',
                'string',
                'max:100',
            ],

            'civil_status' => ['required'],
            'pregnant_woman' => ['required', 'boolean'],
            'highest_educ_attainment' => ['required'],
            'profession_occupation' => ['nullable', 'string', 'max:150'],

            'email_address' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('residents', 'email_address'),
                Rule::unique('users', 'email'),
            ],

            'mobile_no' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('residents', 'mobile_no'),
                Rule::unique('users', 'mobile_number'),
            ],
            'tel_no' => ['nullable', 'string', 'max:20'],

            'blood_type' => ['required'],
            'height' => ['nullable', 'numeric', 'min:0'],
            'weight' => ['nullable', 'numeric', 'min:0'],
            'complexion' => ['nullable'],
            'nationality' => ['required'],

            'registered_voter' => ['required', 'boolean'],
            'resident_voter' => ['required', 'boolean'],
            'last_voted_yr' => [
                'nullable',
                'integer',
                'min:1900',
                'max:' . now()->year,
            ],

            'ethnicity_id' => ['nullable', 'exists:ethnicities,id'],

            'religion' => ['required'],
            'religion_other' => [
                Rule::requiredIf($this->religion === 'others'),
                'nullable',
                'string',
                'max:100',
            ],

            'mother_fname' => ['nullable', 'string', 'max:100'],
            'mother_midname' => ['nullable', 'string', 'max:100'],
            'mother_lname' => ['nullable', 'string', 'max:100'],

            'govt_asst_progam' => ['nullable'],
            'govt_asst_progam_other' => [
                Rule::requiredIf($this->govt_asst_progam === 'others'),
                'nullable',
                'string',
                'max:150',
            ],

            'sectors' => ['nullable', 'array'],
            'sectors.*.sector_id' => [
                'required',
                'exists:sectors,id',
            ],
            'sectors.*.registered' => ['nullable', 'boolean'],

            'relationship_to_hh_head' => [
                'required',
                Rule::enum(HouseholdRelationship::class),
                Rule::notIn([
                    HouseholdRelationship::HouseholdHead->value,
                ]),
            ],

            'source_of_income' => ['nullable', 'string'],
            'source_of_income_other' => [
                Rule::requiredIf($this->source_of_income === 'others'),
                'nullable',
                'string',
                'max:100',
            ],
            'monthly_income' => ['nullable', 'numeric', 'min:0'],

            // Household assignment is determined by the server.
            'household_id' => ['prohibited'],
            'requested_household_id' => ['prohibited'],
            'requested_household_no' => ['prohibited'],
            'household_details' => ['prohibited'],

            // Address is inherited from the existing household.
            'barangay_id' => ['prohibited'],
            'region_id' => ['prohibited'],
            'province_id' => ['prohibited'],
            'city_id' => ['prohibited'],
            'sitio_purok_id' => ['prohibited'],
            'sitio_purok' => ['prohibited'],
            'house_no' => ['prohibited'],
            'street_name' => ['prohibited'],
            'subdivision' => ['prohibited'],
            'zip_code' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'email_address.unique' =>
                'This email address is already registered to another resident or BOAConnect account.',

            'mobile_no.unique' =>
                'This mobile number is already registered to another resident or BOAConnect account.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if (
                $this->sex === 'male' &&
                $this->boolean('pregnant_woman')
            ) {
                $validator->errors()->add(
                    'pregnant_woman',
                    'Male residents cannot be marked as pregnant.'
                );
            }
        });
    }
}
