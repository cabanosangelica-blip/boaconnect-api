<?php

namespace App\Services;

use App\Models\Household;
use App\Models\Resident;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class HouseholdService
{

	public function paginate(array $filters): LengthAwarePaginator
    {
        return Household::query()
            ->with([
                'householdHead:id,household_id,first_name,middle_name,last_name,ext_name',
            ])
            ->where('barangay_id', Auth::user()->barangay_id)
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($searchQuery) use ($search) {
                    $searchQuery
                        ->where('household_name', 'like', "%{$search}%")
                        ->orWhere('household_no', 'like', "%{$search}%")
                        ->orWhere('complete_address', 'like', "%{$search}%");
                });
            })

            ->orderBy(

                $filters['sort'] ?? 'household_name',

                $filters['direction'] ?? 'asc'

            )

            ->paginate(

                $filters['per_page'] ?? 10

            );
    }

    public function store(array $data): Household
    {
        return Household::create([
            ...$data,
            'barangay_id' => Auth::user()->barangay_id,
        ]);
    }

    public function show(Household $household): Household
    {
        return $household;
    }

    public function update(Household $household, array $data): Household
    {
        $household->update($data);

        return $household->refresh();
    }

    public function findForProfilePrint(Household $household): Household
    {
        return Household::query()
            ->with([
                'region',
                'province',
                'city',
                'barangay',
                'sitioPurok',
                'householdHead',
                'residents',
            ])
            ->whereKey($household->id)
            ->where('barangay_id', Auth::user()->barangay_id)
            ->firstOrFail();
    }

    public function assignAuthorizedMember(int $residentId): Household
    {
        return DB::transaction(function () use ($residentId) {
            $household = $this->getHouseholdForAuthenticatedHead();

            $member = Resident::query()
                ->whereKey($residentId)
                ->where('household_id', $household->id)
                ->where('is_household_head', false)
                ->whereHas('user')
                ->lockForUpdate()
                ->firstOrFail();

            $household->authorized_member_id = $member->id;
            $household->save();

            return $household->load('authorizedMember');
        });
    }

    public function revokeAuthorizedMember(): Household
    {
        return DB::transaction(function () {
            $household = $this->getHouseholdForAuthenticatedHead();

            $household->authorized_member_id = null;
            $household->save();

            return $household;
        });
    }

    private function getHouseholdForAuthenticatedHead(): Household
    {
        $resident = Auth::user()?->resident;

        abort_if(
            ! $resident || ! $resident->household_id,
            403,
            'Verified household membership is required.'
        );

        $household = Household::query()
            ->whereKey($resident->household_id)
            ->lockForUpdate()
            ->firstOrFail();

        $isHouseholdHead = $household->residents()
            ->whereKey($resident->id)
            ->where('is_household_head', true)
            ->exists();

        abort_unless(
            $isHouseholdHead,
            403,
            'Only the household head can manage the authorized representative.'
        );

        return $household;
    }
    
}