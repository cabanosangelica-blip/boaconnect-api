<?php

namespace App\Http\Resources\Household;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HouseholdMemberResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' =>
                $this->id,

            'full_name' =>
                $this->full_name,

            'relationship_to_hh_head_name' =>
                $this->relationship_to_hh_head_name,

            'is_household_head' =>
                (bool) $this->is_household_head,

            'registration_status' =>
                $this->householdRegistration?->status,

            'is_authorized_member' =>
                (int) $this->household?->authorized_member_id === (int) $this->id,

            'has_account' => $this->user !== null,
        ];    
    }
}
