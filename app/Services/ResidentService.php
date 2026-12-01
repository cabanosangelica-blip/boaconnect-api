<?php

namespace App\Services;

use App\Models\Household;
use App\Models\Resident;
use App\Models\ResidentHouseholdRegistration;
use App\Models\User;
use App\Models\ResidentContactUpdateRequest as ContactUpdateRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;

class ResidentService
{

    public function paginate(array $filters): LengthAwarePaginator
    {
        return Resident::query()
            ->when(
                $filters['household_id'] ?? null,

                fn ($query, $householdId) =>

                    $query->where('household_id', $householdId)

            )
            ->when(
                $filters['search'] ?? null,
                function ($query, $search) {
                    $query->where(function ($query) use ($search) {
                        $query
                            ->where('last_name', 'like', "%{$search}%")
                            ->orWhere('first_name', 'like', "%{$search}%");
                    });
                }
            )
            ->orderBy(
                $filters['sort'] ?? 'last_name',
                $filters['direction'] ?? 'asc'
            )
            ->paginate(
                $filters['per_page'] ?? 10
            );
    }

    public function paginateForDemographics(
        array $filters,
        int $barangayId
    ): LengthAwarePaginator {

        return Resident::query()
            ->where('barangay_id', $barangayId)

            ->when(
                $filters['sector_code'] ?? null,
                function ($query, $sectorCode) use ($filters) {

                    $registrableSectors = [
                        'senior_citizen',
                        'pwd',
                        'solo_parent',
                    ];

                    $registrationStatus = in_array(
                        $sectorCode,
                        $registrableSectors,
                        true
                    )
                        ? ($filters['registration_status'] ?? null)
                        : null;

                    $query->whereHas(
                        'residentSectors',
                        function ($query) use (
                            $sectorCode,
                            $registrationStatus
                        ) {

                            $query->whereHas(
                                'sector',
                                function ($query) use ($sectorCode) {
                                    $query
                                        ->where('sector_code', $sectorCode)
                                        ->where('is_active', true);
                                }
                            );

                            if ($registrationStatus === 'registered') {
                                $query->where('registered', true);
                            }

                            if ($registrationStatus === 'unregistered') {
                                $query->where('registered', false);
                            }
                        }
                    );
                }
            )

            ->when(
                $filters['highest_educ_attainment'] ?? null,
                fn ($query, $attainment) =>
                    $query->where(
                        'highest_educ_attainment',
                        $attainment
                    )
            )

            ->when(
                $filters['civil_status'] ?? null,
                function ($query, $civilStatus) {
                    if ($civilStatus === 'not_specified') {
                        $query->where(function ($query) {
                            $query
                                ->whereNull('civil_status')
                                ->orWhereRaw("TRIM(civil_status) = ''");
                        });

                        return;
                    }

                    $query->where('civil_status', $civilStatus);
                }
            )

            ->when(
                $filters['blood_type'] ?? null,
                function ($query, $bloodType) {
                    if ($bloodType === 'not_specified') {
                        $query->where(function ($query) {
                            $query
                                ->whereNull('blood_type')
                                ->orWhereRaw("TRIM(blood_type) = ''");
                        });

                        return;
                    }

                    $query->where('blood_type', $bloodType);
                }
            )

            ->when(
                $filters['voter_category'] ?? null,
                function ($query, $voterCategory) {
                    if ($voterCategory === 'registered') {
                        $query->where('registered_voter', true);
                    }

                    if ($voterCategory === 'not_registered') {
                        $query->where('registered_voter', false);
                    }
                }
            )

            ->when(
                $filters['govt_asst_progam'] ?? null,
                function ($query, $program) {
                    if ($program === 'not_specified') {
                        $query->where(function ($query) {
                            $query
                                ->whereNull('govt_asst_progam')
                                ->orWhereRaw("TRIM(govt_asst_progam) = ''");
                        });

                        return;
                    }

                    $query->where('govt_asst_progam', $program);
                }
            )

            ->when(
                $filters['sex'] ?? null,
                fn ($query, $sex) =>
                    $query->where('sex', $sex)
            )
            ->when(
                $filters['age_group'] ?? null,
                function ($query, $ageGroup) {

                    $groups = [
                        '0_5' => [0, 5],
                        '6_12' => [6, 12],
                        '13_17' => [13, 17],
                        '18_24' => [18, 24],
                        '25_34' => [25, 34],
                        '35_44' => [35, 44],
                        '45_59' => [45, 59],
                        '60_plus' => [60, null],
                    ];

                    [$minAge, $maxAge] = $groups[$ageGroup];

                    $today = now()->startOfDay();

                    $maxDateOfBirth = $today->copy()->subYears($minAge);

                    $query->whereNotNull('date_of_birth');

                    if ($maxAge !== null) {
                        $minDateOfBirth = $today->copy()->subYears($maxAge + 1);

                        $query
                            ->where('date_of_birth', '>', $minDateOfBirth)
                            ->where('date_of_birth', '<=', $maxDateOfBirth);
                    } else {
                        $query->where(
                            'date_of_birth',
                            '<=',
                            $maxDateOfBirth
                        );
                    }
                }
            )

            ->when(
                $filters['search'] ?? null,
                function ($query, $search) {
                    $query->where(function ($query) use ($search) {
                        $query
                            ->where('last_name', 'like', "%{$search}%")
                            ->orWhere('first_name', 'like', "%{$search}%");
                    });
                }
            )

            ->orderBy(
                $filters['sort'] ?? 'last_name',
                $filters['direction'] ?? 'asc'
            )

            ->paginate($filters['per_page'] ?? 10);
    }

    public function getDemographicResidentsForPrint(int $barangayId)
    {
        return Resident::query()
            ->where('barangay_id', $barangayId)
            ->with([
                'residentSectors' => function ($query) {
                    $query->whereHas('sector', function ($sectorQuery) {
                        $sectorQuery->where('is_active', true);
                    })->with('sector');
                },
                'ethnicity',
            ])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();
    }

    public function store(array $data): Resident
    {

        return DB::transaction(function () use ($data) {

            if ($data['is_household_head'] ?? false) {

                $this->validateHouseholdHead(
                    $data['household_id']
                );

            }

            $sectors = $data['sectors'] ?? [];

            unset($data['sectors']);

            $resident = Resident::create([
                ...$data,
                'is_household_head' => $data['is_household_head'] ?? false,
            ]);

            $this->syncResidentSectors(
                $resident,
                $sectors
            );

            return $resident->load(
                'residentSectors.sector'
            );

        });
    }

    public function show(Resident $resident): Resident
    {
        return $resident->load([
            'ethnicity',
            'residentSectors',
            'household',
            'householdRegistration.requestedHousehold',
        ]);
    }

    public function update(Resident $resident, array $data): Resident
    {
        return DB::transaction(function () use (
            $resident,
            $data
        ) {

            /*
            |--------------------------------------------------------------------------
            | Ensure only one Household Head per Household
            |--------------------------------------------------------------------------
            */

            if ($data['is_household_head'] ?? false) {

                $this->validateHouseholdHead(
                    $resident->household_id,
                    $resident->id
                );
            }

            $sectors = $data['sectors'] ?? [];

            unset($data['sectors']);

            $resident->update($data);

            $this->syncResidentSectors(
                $resident,
                $sectors
            );

            return $resident->refresh()
                ->load(
                    'residentSectors.sector'
                );

        });
    }

    private function validateHouseholdHead(
        int $householdId,
        ?int $ignoreResidentId = null
    ): void {

        $query = Resident::where(
            'household_id',
            $householdId
        )
        ->where('is_household_head', true);

        if ($ignoreResidentId) {

            $query->where(
                'id',
                '!=',
                $ignoreResidentId
            );

        }

        if ($query->exists()) {

            throw ValidationException::withMessages([

                'is_household_head' =>

                    'This household already has a designated household head.',

            ]);

        }

    }

    public function syncResidentSectors(
        Resident $resident,
        array $sectors
    ): void {

        $resident->residentSectors()->delete();

        foreach ($sectors as $sector) {

            $resident->residentSectors()->create([

                'sector_id' => $sector['sector_id'],

                'registered' => $sector['registered'] ?? null,

            ]);

        }

    }

    /**
     * Create a resident registration without household assignment.
     *
     * Called by the public resident registration flow.
     */
    public function storeUnassignedRegistration(array $data): Resident
    {
        $sectors = $data['sectors'] ?? [];

        unset($data['sectors']);

        $resident = Resident::create([
            ...$data,
            'household_id' => null,
            'is_household_head' => false,
        ]);

        $this->syncResidentSectors($resident, $sectors);

        return $resident->load('residentSectors.sector');
    }

    public function availableResidentsForUser(int $barangayId)
    {
        return Resident::query()
            ->whereHas('household', function ($household) use ($barangayId) {
                $household->where('barangay_id', $barangayId);
            })
            ->whereDoesntHave('user')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->map(fn ($resident) => [
                'id' => $resident->id,
                'value' => $resident->id,
                'label' => $resident->full_name,
                'email' => $resident->email_address,
                'mobile_number' => $resident->mobile_no,
            ])
            ->values();
    }

    public function availableResidentsForWalkIn(
        int $barangayId,
        ?string $search = null
    ) {
        return Resident::query()
            ->where('barangay_id', $barangayId)
            ->when(
                $search,
                function ($query, $search) {
                    $query->where(function ($query) use ($search) {
                        $query
                            ->where('first_name', 'like', "%{$search}%")
                            ->orWhere('middle_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%");
                    });
                }
            )
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->limit(30)
            ->get()
            ->map(fn ($resident) => [
                'id' => $resident->id,
                'value' => $resident->id,
                'label' => $resident->full_name,
                'email' => $resident->email_address,
                'mobile_number' => $resident->mobile_no,
            ])
            ->values();
    }
    
    public function residentRegistrations(array $filters): LengthAwarePaginator
    {
        return Resident::query()
            ->where('barangay_id', Auth::user()->barangay_id)
            ->whereHas('householdRegistration', function ($query) use ($filters) {
                $query->when(
                    $filters['status'] ?? 'pending',
                    function ($query, $status) {
                        $query->where('status', $status);
                    }
                );
            })
            ->when(
                $filters['search'] ?? null,
                function ($query, $search) {
                    $query->where(function ($query) use ($search) {
                        $query
                            ->where('last_name', 'like', "%{$search}%")
                            ->orWhere('first_name', 'like', "%{$search}%");
                    });
                }
            )
            ->orderBy(
                $filters['sort'] ?? 'last_name',
                $filters['direction'] ?? 'asc'
            )
            ->paginate($filters['per_page'] ?? 10);
    }

    public function updateHouseholdResident(
        Resident $resident,
        array $data
    ): Resident {
        return DB::transaction(function () use ($resident, $data) {

            $user = Auth::user();

            // Lock the resident to prevent simultaneous approval.
            $resident = Resident::query()
                ->whereKey($resident->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Enforce barangay ownership.
            if (
                !$user->barangay_id ||
                $resident->barangay_id !== $user->barangay_id
            ) {
                throw ValidationException::withMessages([
                    'resident' => 'You are not authorized to review this resident registration.',
                ]);
            }

            // Lock the registration record.
            $registration = ResidentHouseholdRegistration::query()
                ->where('resident_id', $resident->id)
                ->lockForUpdate()
                ->first();

            if (!$registration) {
                throw ValidationException::withMessages([
                    'registration' => 'Resident registration details were not found.',
                ]);
            }

            if ($registration->status !== ResidentHouseholdRegistration::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'registration' => 'This resident registration is not pending review.',
                ]);
            }

            if ($resident->household_id !== null) {
                throw ValidationException::withMessages([
                    'registration' => 'This resident is already assigned to a household.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Household Head Registration
            |--------------------------------------------------------------------------
            */

            if ($registration->requested_household_id === null) {

                $details = $registration->household_details;

                if (!is_array($details) || empty($details)) {
                    throw ValidationException::withMessages([
                        'household_details' => 'Household details are missing.',
                    ]);
                }

                if (empty($data['household_no'])) {
                    throw ValidationException::withMessages([
                        'household_no' => 'A household number is required.',
                    ]);
                }

                // Only copy fields that belong to the households table.
                $householdFields = [
                    'region_id',
                    'province_id',
                    'city_id',
                    'zip_code',
                    'sitio_purok',
                    'house_no',
                    'street_name',
                    'subdivision',
                    'complete_address',
                    'no_of_family',
                    'no_of_hh_member',
                    'no_of_migrant',
                    'household_type',
                    'household_type_other',
                    'tenure_status',
                    'tenure_status_other',
                    'household_unit',
                    'household_unit_other',
                    'household_name',
                    'monthly_income',
                ];

                $householdData = array_intersect_key(
                    $details,
                    array_flip($householdFields)
                );

                $household = Household::create([
                    ...$householdData,
                    'barangay_id' => $resident->barangay_id,
                    'sitio_purok_id' => $resident->sitio_purok_id,
                    'household_no' => $data['household_no'],
                ]);

                $resident->update([
                    'household_id' => $household->id,
                    'is_household_head' => true,
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Non-Head Registration
            |--------------------------------------------------------------------------
            */

            else {

                $household = Household::query()
                    ->whereKey($registration->requested_household_id)
                    ->where('barangay_id', $user->barangay_id)
                    ->lockForUpdate()
                    ->first();

                if (!$household) {
                    throw ValidationException::withMessages([
                        'household' => 'The requested household does not exist in your barangay.',
                    ]);
                }

                $resident->update([
                    'household_id' => $household->id,
                    'is_household_head' => false,
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Mark Registration as Reviewed
            |--------------------------------------------------------------------------
            */

            $registration->update([
                'status' => ResidentHouseholdRegistration::STATUS_APPROVED,
                'rejection_reason' => null,
                'reviewed_by' => $user->id,
                'reviewed_at' => now(),
            ]);

            return $resident->refresh()->load([
                'household',
                'residentSectors.sector',
            ]);
        });
    }

    public function rejectHouseholdResident(
        Resident $resident,
        string $rejectionReason
    ): Resident {
        return DB::transaction(function () use ($resident, $rejectionReason) {

            $user = Auth::user();

            $resident = Resident::query()
                ->whereKey($resident->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                !$user->barangay_id ||
                $resident->barangay_id !== $user->barangay_id
            ) {
                throw ValidationException::withMessages([
                    'resident' => 'You are not authorized to review this resident registration.',
                ]);
            }

            if ($resident->household_id !== null) {
                throw ValidationException::withMessages([
                    'registration' => 'This resident is already assigned to a household.',
                ]);
            }

            $registration = ResidentHouseholdRegistration::query()
                ->where('resident_id', $resident->id)
                ->lockForUpdate()
                ->first();

            if (!$registration) {
                throw ValidationException::withMessages([
                    'registration' => 'Resident registration details were not found.',
                ]);
            }

            if ($registration->status !== ResidentHouseholdRegistration::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'registration' => 'This resident registration is not pending review.',
                ]);
            }

            $registration->update([
                'status' => ResidentHouseholdRegistration::STATUS_REJECTED,
                'rejection_reason' => $rejectionReason,
                'reviewed_by' => $user->id,
                'reviewed_at' => now(),
            ]);

            return $resident->refresh()->load([
                'household',
                'householdRegistration.requestedHousehold',
                'residentSectors.sector',
            ]);
        });
    }

    public function findForProfilePrint(Resident $resident): Resident
    {
        return Resident::query()
            ->with([
                'region',
                'province',
                'city',
                'barangay',
                'sitioPurok',
                'ethnicity',
                'household',
                'sectors',
            ])
            ->whereKey($resident->id)
            ->where('barangay_id', Auth::user()->barangay_id)
            ->firstOrFail();
    }

    public function updateOwnProfile(
        Resident $resident,
        array $data
    ): Resident {
        return DB::transaction(function () use ($resident, $data) {

            $user = Auth::user();
            
            $resident = Resident::query()
                ->whereKey($resident->id)
                ->lockForUpdate()
                ->firstOrFail();

            /*
            |--------------------------------------------------------------------------
            | Prevent Changing Barangay After Household Assignment
            |--------------------------------------------------------------------------
            */

            if (
                $resident->household_id !== null &&
                (int) $resident->barangay_id !== (int) $data['barangay_id']
            ) {
                throw ValidationException::withMessages([
                    'barangay_id' => 'Your barangay cannot be changed while you are assigned to a household. Please contact your Barangay Secretary for assistance.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Update Resident Information
            |--------------------------------------------------------------------------
            */

            $sectors = $data['sectors'] ?? null;

            unset($data['sectors']);

            $resident->update($data);

            if ($user) {
                $user->mobile_number = $resident->mobile_no;
                $user->save();
            }

            if ($sectors !== null) {
                $this->syncResidentSectors($resident, $sectors);
            }

            return $resident->refresh()->load([
                'ethnicity',
                'residentSectors.sector',
                'household',
                'householdRegistration.requestedHousehold',
            ]);
        });
    }

    public function storeHouseholdMember(array $data): Resident
    {
        return DB::transaction(function () use ($data) {

            $user = Auth::user();
            $resident = $user?->resident;

            if (! $resident || ! $resident->household_id) {
                throw ValidationException::withMessages([
                    'household' => 'Verified household membership is required.',
                ]);
            }

            $household = Household::query()
                ->whereKey($resident->household_id)
                ->lockForUpdate()
                ->firstOrFail();

            $isHouseholdHead = $resident->is_household_head
                && $household->residents()
                    ->whereKey($resident->id)
                    ->exists();

            $isAuthorizedMember = (int) $household->authorized_member_id
                === (int) $resident->id;

            if (! $isHouseholdHead && ! $isAuthorizedMember) {
                throw ValidationException::withMessages([
                    'household' => 'You are not authorized to add household members.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Check for an Existing Resident
            |--------------------------------------------------------------------------
            */

            $query = Resident::query()
                ->where('barangay_id', $household->barangay_id)
                ->whereRaw(
                    'LOWER(TRIM(first_name)) = ?',
                    [mb_strtolower(trim($data['first_name']))]
                )
                ->whereRaw(
                    'LOWER(TRIM(last_name)) = ?',
                    [mb_strtolower(trim($data['last_name']))]
                )
                ->whereDate('date_of_birth', $data['date_of_birth'])
                ->where('sex', $data['sex']);

            // Apply middle-name matching when provided.
            if (filled($data['middle_name'] ?? null)) {
                $query->whereRaw(
                    'LOWER(TRIM(middle_name)) = ?',
                    [mb_strtolower(trim($data['middle_name']))]
                );
            }

            // Apply suffix matching when provided.
            if (filled($data['ext_name'] ?? null)) {
                $query->whereRaw(
                    'LOWER(TRIM(ext_name)) = ?',
                    [mb_strtolower(trim($data['ext_name']))]
                );
            }

            $matches = $query
                ->lockForUpdate()
                ->get();

            if ($matches->count() > 1) {
                throw ValidationException::withMessages([
                    'first_name' => 'Multiple existing residents match the submitted information. Please contact the Barangay Secretary for verification.',
                ]);
            }

            $existingResident = $matches->first();

            if ($existingResident) {

                if ($existingResident->household_id !== null) {
                    throw ValidationException::withMessages([
                        'first_name' => 'This resident is already assigned to a household. Please contact the Barangay Secretary.',
                    ]);
                }

                if ($existingResident->hasAccount()) {
                    throw ValidationException::withMessages([
                        'first_name' => 'This resident already has a BOAConnect account or registration in progress. Please contact the Barangay Secretary.',
                    ]);
                }

                if ($existingResident->householdRegistration()->exists()) {
                    throw ValidationException::withMessages([
                        'first_name' => 'This resident already has a household registration awaiting review. Please contact the Barangay Secretary.',
                    ]);
                }

                // Reuse the existing resident record.
                $residentData = $existingResident;

            } else {

                /*
                |--------------------------------------------------------------------------
                | No Existing Match - Create a New Resident
                |--------------------------------------------------------------------------
                */

                $data = [
                    ...$data,
                    'barangay_id' => $household->barangay_id,
                    'region_id' => $household->region_id,
                    'province_id' => $household->province_id,
                    'city_id' => $household->city_id,
                    'sitio_purok_id' => $household->sitio_purok_id,
                    'sitio_purok' => $household->sitio_purok,
                    'house_no' => $household->house_no,
                    'street_name' => $household->street_name,
                    'subdivision' => $household->subdivision,
                    'zip_code' => $household->zip_code,
                ];

                /*
                |--------------------------------------------------------------------------
                | Check Contact Information Availability
                |--------------------------------------------------------------------------
                */

                $contacts = [
                    'email_address' => [
                        'resident_column' => 'email_address',
                        'user_column' => 'email',
                    ],
                    'mobile_no' => [
                        'resident_column' => 'mobile_no',
                        'user_column' => 'mobile_number',
                    ],
                ];

                foreach ($contacts as $field => $columns) {
                    $value = $data[$field] ?? null;

                    if (blank($value)) {
                        continue;
                    }

                    $residentExists = Resident::query()
                        ->where($columns['resident_column'], $value)
                        ->lockForUpdate()
                        ->exists();

                    $userExists = User::withTrashed()
                        ->where($columns['user_column'], $value)
                        ->lockForUpdate()
                        ->exists();

                    if ($residentExists || $userExists) {
                        throw ValidationException::withMessages([
                            $field => $field === 'email_address'
                                ? 'This email address is already registered to another resident or BOAConnect account.'
                                : 'This mobile number is already registered to another resident or BOAConnect account.',
                        ]);
                    }
                }

                $residentData = $this->storeUnassignedRegistration($data);
            }

            /*
            |--------------------------------------------------------------------------
            | Submit for Secretary Verification
            |--------------------------------------------------------------------------
            */

            ResidentHouseholdRegistration::create([
                'resident_id' => $residentData->id,
                'requested_household_id' => $household->id,
                'household_details' => null,
                'status' => ResidentHouseholdRegistration::STATUS_PENDING,
            ]);

            return $residentData->refresh()->load([
                'householdRegistration',
                'residentSectors.sector',
            ]);
        });
    }

    public function updateHouseholdMember(
        Resident $member,
        array $data
    ): Resident {
        return DB::transaction(function () use ($member, $data) {

            $user = Auth::user();
            $resident = $user?->resident;

            if (! $resident || ! $resident->household_id) {
                throw ValidationException::withMessages([
                    'household' => 'Verified household membership is required.',
                ]);
            }

            $household = Household::query()
                ->whereKey($resident->household_id)
                ->lockForUpdate()
                ->firstOrFail();

            $isHouseholdHead = $resident->is_household_head
                && $household->residents()
                    ->whereKey($resident->id)
                    ->exists();

            $isAuthorizedMember = (int) $household->authorized_member_id
                === (int) $resident->id;

            if (! $isHouseholdHead && ! $isAuthorizedMember) {
                throw ValidationException::withMessages([
                    'household' => 'You are not authorized to edit household members.',
                ]);
            }

            // Lock the target resident.
            $member = Resident::query()
                ->whereKey($member->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Only pending members of this household may be edited.
            if ($member->household_id !== null) {
                throw ValidationException::withMessages([
                    'member' => 'Only household members pending Secretary verification can be edited.',
                ]);
            }

            $registration = ResidentHouseholdRegistration::query()
                ->where('resident_id', $member->id)
                ->lockForUpdate()
                ->first();

            if (
                ! $registration ||
                $registration->status !== ResidentHouseholdRegistration::STATUS_PENDING ||
                (int) $registration->requested_household_id !== (int) $household->id
            ) {
                throw ValidationException::withMessages([
                    'member' => 'This member is not pending verification under your household.',
                ]);
            }

            // Never allow changes to household assignment or review metadata.
            $sectors = $data['sectors'] ?? null;
            unset($data['sectors']);

            $member->update($data);

            if ($sectors !== null) {
                $this->syncResidentSectors($member, $sectors);
            }

            return $member->refresh()->load([
                'householdRegistration',
                'residentSectors.sector',
                'household',
            ]);
        });
    }

    public function contactUpdateRequests(array $filters): LengthAwarePaginator
    {
        $user = Auth::user();

        abort_unless(
            $user &&
            $user->hasRole('Secretary') &&
            $user->barangay_id,
            403,
            'You are not authorized to review contact-correction requests.'
        );

        return ContactUpdateRequest::query()
            ->with(['resident.household', 'reviewer'])
            ->whereHas('resident', function ($query) use ($user) {
                $query->where('barangay_id', $user->barangay_id);
            })
            ->when(
                $filters['status'] ?? 'pending',
                fn ($query, $status) => $query->where('status', $status)
            )
            ->when(
                $filters['search'] ?? null,
                function ($query, $search) {
                    $query->where(function ($query) use ($search) {
                        $query
                            ->whereHas('resident', function ($resident) use ($search) {
                                $resident->where(function ($resident) use ($search) {
                                    $resident
                                        ->where('first_name', 'like', "%{$search}%")
                                        ->orWhere('last_name', 'like', "%{$search}%");
                                });
                            })
                            ->orWhere('requested_contact', 'like', "%{$search}%");
                    });
                }
            )
            ->latest()
            ->paginate($filters['per_page'] ?? 10);
    }

    public function approveContactUpdateRequest(
        ContactUpdateRequest $contactRequest
    ): ContactUpdateRequest {
        return DB::transaction(function () use ($contactRequest) {
            $user = Auth::user();

            abort_unless(
                $user &&
                $user->hasRole('Secretary') &&
                $user->barangay_id,
                403,
                'You are not authorized to review contact-correction requests.'
            );

            $contactRequest = ContactUpdateRequest::query()
                ->whereKey($contactRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            $resident = Resident::query()
                ->whereKey($contactRequest->resident_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $resident->barangay_id !== (int) $user->barangay_id) {
                abort(403, 'You are not authorized to review this request.');
            }

            if ($contactRequest->status !== 'pending') {
                throw ValidationException::withMessages([
                    'request' => 'This contact-correction request is no longer pending.',
                ]);
            }

            $contactColumn = $contactRequest->contact_type === 'email'
                ? 'email_address'
                : 'mobile_no';

            $userColumn = $contactRequest->contact_type === 'email'
                ? 'email'
                : 'mobile_number';

            // Prevent an older request from overwriting a newer contact change.
            if ($resident->{$contactColumn} !== $contactRequest->current_contact) {
                throw ValidationException::withMessages([
                    'request' => 'The resident contact information has changed since this request was submitted. The request can no longer be approved.',
                ]);
            }

            // A contact correction is only for residents without an account.
            if (User::withTrashed()->where('resident_id', $resident->id)->exists()) {
                throw ValidationException::withMessages([
                    'request' => 'This resident now has a BOAConnect account. The contact-correction request can no longer be approved.',
                ]);
            }

            $residentContactExists = Resident::query()
                ->where($contactColumn, $contactRequest->requested_contact)
                ->where('id', '!=', $resident->id)
                ->exists();

            $userContactExists = User::withTrashed()
                ->where($userColumn, $contactRequest->requested_contact)
                ->exists();

            if ($residentContactExists || $userContactExists) {
                throw ValidationException::withMessages([
                    'requested_contact' => 'The requested contact information is no longer available.',
                ]);
            }

            // Update only the contact field covered by this request.
            $resident->update([
                $contactColumn => $contactRequest->requested_contact,
            ]);

            $contactRequest->update([
                'status' => 'approved',
                'reviewed_by' => $user->id,
                'reviewed_at' => now(),
                'rejection_reason' => null,
            ]);

            return $contactRequest->refresh()->load([
                'resident',
                'reviewer',
            ]);
        });
    }

    public function rejectContactUpdateRequest(
        ContactUpdateRequest $contactRequest,
        string $rejectionReason
    ): ContactUpdateRequest {
        return DB::transaction(function () use ($contactRequest, $rejectionReason) {
            $user = Auth::user();

            abort_unless(
                $user &&
                $user->hasRole('Secretary') &&
                $user->barangay_id,
                403,
                'You are not authorized to review contact-correction requests.'
            );

            $contactRequest = ContactUpdateRequest::query()
                ->whereKey($contactRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            $resident = Resident::query()
                ->whereKey($contactRequest->resident_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ((int) $resident->barangay_id !== (int) $user->barangay_id) {
                abort(403, 'You are not authorized to review this request.');
            }

            if ($contactRequest->status !== 'pending') {
                throw ValidationException::withMessages([
                    'request' => 'This contact-correction request is no longer pending.',
                ]);
            }

            $contactRequest->update([
                'status' => 'rejected',
                'rejection_reason' => $rejectionReason,
                'reviewed_by' => $user->id,
                'reviewed_at' => now(),
            ]);

            return $contactRequest->refresh()->load([
                'resident',
                'reviewer',
            ]);
        });
    }

}