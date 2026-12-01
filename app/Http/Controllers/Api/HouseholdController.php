<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Household\HouseholdIndexRequest;
use App\Http\Requests\Household\StoreHouseholdRequest;
use App\Http\Requests\Household\UpdateHouseholdRequest;
use App\Http\Resources\Household\HouseholdCollection;
use App\Http\Resources\Household\HouseholdResource;
use App\Http\Resources\Household\HouseholdMemberResource;
use App\Http\Resources\Resident\ResidentResource;
use App\Http\Requests\Household\StoreHouseholdMemberRequest;
use App\Http\Requests\Household\UpdateHouseholdMemberRequest;
use App\Models\Household;
use App\Models\Resident;
use App\Services\HouseholdService;
use App\Services\ResidentService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HouseholdController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected HouseholdService $service,
        protected ResidentService $residentService
    ) {}

    public function index(HouseholdIndexRequest $request)
    {
        $households = $this->service->paginate(

            $request->validated()

        );

        return $this->paginated(

            $households,

            new HouseholdCollection($households),

            'Households retrieved successfully.'

        );
    }

    public function store(StoreHouseholdRequest $request)
    {
        $user = $this->service->store(

            $request->validated()

        );

        return $this->success(

            new HouseholdResource($user),

            'Household created successfully.'

        );
    }

    public function show(Household $household)
    {
        return $this->success(

            new HouseholdResource(

                $this->service->show($household)

            )

        );
    }

    public function update(UpdateHouseholdRequest $request, Household $household)
    {
        $household = $this->service->update(

            $household,

            $request->validated()

        );

        return $this->success(

            new HouseholdResource($household),

            'Household updated successfully.'

        );
    }
    
    public function members(Request $request)
    {
        $resident = $request->user()->resident;

        abort_if(! $resident, 403, 'Resident account is required.');
        abort_if(! $resident->household, 403, 'Verified household membership is required.');

        $household = $resident->household;

        $members = Resident::query()
            ->where(function ($query) use ($household) {
                $query->where('household_id', $household->id)
                    ->orWhereHas('householdRegistration', function ($registrationQuery) use ($household) {
                        $registrationQuery->where(
                            'requested_household_id',
                            $household->id
                        );
                    });
            })
            ->with([
                'householdRegistration',
                'household',
                'user',
            ])
            ->orderBy('first_name')
            ->get();

        return $this->success([
            'household' => [
                'id' => $household->id,
                'household_no' => $household->household_no,
                'household_name' => $household->household_name,
                'household_type' => $household->household_type,
                'household_type_name' => $household->household_type?->label(),
                'household_type_other' => $household->household_type_other,
                'tenure_status' => $household->tenure_status,
                'tenure_status_name' => $household->tenure_status?->label(),
                'tenure_status_other' => $household->tenure_status_other,
                'household_unit' => $household->household_unit,
                'household_unit_name' => $household->household_unit?->label(),
                'household_unit_other' => $household->household_unit_other,
                'complete_address' => $household->complete_address,
                'sitio_purok' => $household->sitio_purok,
                'no_of_family' => $household->no_of_family,
                'no_of_hh_member' => $household->no_of_hh_member,
                'no_of_migrant' => $household->no_of_migrant,
                'monthly_income' => $household->monthly_income,
            ],
            'members' => HouseholdMemberResource::collection($members)->resolve($request),
        ], 'Household information retrieved successfully.');
    }

    public function memberDetails(Request $request, Resident $member)
    {
        $resident = $request->user()->resident;

        abort_if(
            ! $resident,
            403,
            'Resident account is required.'
        );

        abort_if(
            ! $resident->household_id,
            403,
            'Verified household membership is required.'
        );

        $householdId = $resident->household_id;

        $belongsToHousehold = Resident::query()
            ->whereKey($member->id)
            ->where(function ($query) use ($householdId) {

                $query->where('household_id', $householdId)

                    ->orWhere(function ($pendingQuery) use ($householdId) {

                        $pendingQuery
                            ->whereNull('household_id')
                            ->whereHas('householdRegistration', function ($registrationQuery) use ($householdId) {
                                $registrationQuery
                                    ->where('requested_household_id', $householdId)
                                    ->where('status', 'pending');
                            });

                    });

            })
            ->exists();

        abort_unless(
            $belongsToHousehold,
            404,
            'Household member not found.'
        );

        $member->load([
            'region',
            'province',
            'city',
            'barangay',
            'sitioPurok',
            'ethnicity',
            'residentSectors.sector',
            'household',
            'householdRegistration.requestedHousehold',
        ]);

        return $this->success(
            new ResidentResource($member),
            'Household member details retrieved successfully.'
        );
    }

    public function householdNumbers()
    {
        $households = Household::where('barangay_id', Auth::user()->barangay_id)
            ->orderBy('household_no')
            ->get()
            ->map(fn ($household) => [
                'value' => $household->id,
                'name' => $household->household_no
            ]);

        return response()->json($households);
    }

    public function assignAuthorizedMember(Request $request)
    {
        $data = $request->validate([
            'resident_id' => [
                'required',
                'integer',
                'exists:residents,id',
            ],
        ]);

        $household = $this->service->assignAuthorizedMember(
            $data['resident_id']
        );

        return $this->success(
            [
                'authorized_member_id' => $household->authorized_member_id,
            ],
            'Authorized representative assigned successfully.'
        );
    }

    public function revokeAuthorizedMember()
    {
        $this->service->revokeAuthorizedMember();

        return $this->success(
            null,
            'Authorized representative revoked successfully.'
        );
    }

    public function storeMember(StoreHouseholdMemberRequest $request)
    {
        $resident = $this->residentService->storeHouseholdMember(
            $request->validated()
        );

        return $this->success(
            new HouseholdMemberResource($resident),
            'Family member submitted for Secretary verification successfully.'
        );
    }

    public function updateMember(
        UpdateHouseholdMemberRequest $request,
        Resident $member
    ) {
        $member = $this->residentService->updateHouseholdMember(
            $member,
            $request->validated()
        );

        return $this->success(
            new ResidentResource($member),
            'Household member updated successfully.'
        );
    }
}
