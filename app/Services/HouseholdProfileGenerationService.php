<?php

namespace App\Services;

use App\Enums\TenureStatus;
use App\Models\Household;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;

class HouseholdProfileGenerationService
{
    public function generate(Household $household): string
    {
        $members = $this->orderedMembers($household->residents);

        $data = [
            'household' => $household,
            'members' => $members,
            'householdType' => $household->household_type?->label(),
            'tenureStatus' => $this->tenureStatusLabel($household),
            'householdUnit' => $household->household_unit?->label(),
        ];

        return Pdf::loadView(
            'households.household-profile',
            $data
        )
            ->setPaper('a4', 'landscape')
            ->output();
    }

    private function tenureStatusLabel(Household $household): ?string
    {
        if (! $household->tenure_status) {
            return null;
        }

        return TenureStatus::tryFrom(
            $household->tenure_status
        )?->label() ?? $household->tenure_status;
    }

    private function orderedMembers(Collection $members): Collection
    {
        return $members
            ->sort(function ($a, $b) {
                $aPriority = $this->memberPriority($a);
                $bPriority = $this->memberPriority($b);

                if ($aPriority !== $bPriority) {
                    return $aPriority <=> $bPriority;
                }

                // Children are ordered from oldest to youngest.
                if ($this->isChild($a) && $this->isChild($b)) {
                    $aDate = $a->date_of_birth?->timestamp ?? 0;
                    $bDate = $b->date_of_birth?->timestamp ?? 0;

                    if ($aDate !== $bDate) {
                        return $bDate <=> $aDate;
                    }
                }

                return [
                    $a->last_name,
                    $a->first_name,
                ] <=> [
                    $b->last_name,
                    $b->first_name,
                ];
            })
            ->values();
    }

    private function memberPriority($resident): int
    {
        if ($resident->is_household_head) {
            return 0;
        }

        $relationship = $resident->relationship_to_hh_head?->value;

        return match ($relationship) {
            'spouse',
            'common_law_partner' => 1,

            'son',
            'daughter',
            'stepson',
            'stepdaughter' => $this->isEverMarried($resident) ? 3 : 2,

            'son_in_law',
            'daughter_in_law' => 4,

            'grandson',
            'granddaughter',
            'father',
            'mother',
            'father_in_law',
            'mother_in_law',
            'brother',
            'sister',
            'brother_in_law',
            'sister_in_law',
            'uncle',
            'aunt',
            'nephew',
            'niece',
            'other_relative' => 5,

            'boarder',
            'domestic_helper',
            'other_non_relative' => 6,

            default => 99,
        };
    }

    private function isChild($resident): bool
    {
        return in_array(
            $resident->relationship_to_hh_head?->value,
            [
                'son',
                'daughter',
                'stepson',
                'stepdaughter',
            ],
            true
        );
    }

    private function isEverMarried($resident): bool
    {
        return in_array(
            $resident->civil_status?->value,
            [
                'married',
                'common_law',
                'widowed',
                'divorced',
                'separated',
                'annulled',
            ],
            true
        );
    }
}