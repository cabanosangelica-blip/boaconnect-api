<?php

namespace App\Services\ResidentAuth;

use App\Models\Resident;
use App\Models\User;
use App\Models\VerificationCode;

use App\Enums\ResidentMatchResult;
use App\Enums\VerificationChannel;
use App\Enums\VerificationPurpose;

use App\Services\Auth\DTOs\ResidentMatchResponse;

use Illuminate\Support\Str;

class ResidentMatchingService
{
    public function match(
        array $data
    ): ResidentMatchResponse {

        /*
        |--------------------------------------------------------------------------
        | Find Verification
        |--------------------------------------------------------------------------
        */

        $verification = VerificationCode::query()

            ->where(
                'verification_token',
                $data['verification_token']
            )

            ->first();

        if (! $verification) {

            return new ResidentMatchResponse(
                false,
                ResidentMatchResult::INVALID_TOKEN->message(),
                ResidentMatchResult::INVALID_TOKEN,
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Validate Verification Purpose
        |--------------------------------------------------------------------------
        */

        if (
            $verification->purpose !==
            VerificationPurpose::REGISTER
        ) {

            return new ResidentMatchResponse(
                false,
                ResidentMatchResult::INVALID_TOKEN->message(),
                ResidentMatchResult::INVALID_TOKEN,
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Validate Verification State
        |--------------------------------------------------------------------------
        */

        if (! $verification->isVerified()) {

            return new ResidentMatchResponse(
                false,
                ResidentMatchResult::INVALID_TOKEN->message(),
                ResidentMatchResult::INVALID_TOKEN,
            );

        }

        if ($verification->isConsumed()) {

            return new ResidentMatchResponse(
                false,
                ResidentMatchResult::TOKEN_ALREADY_USED->message(),
                ResidentMatchResult::TOKEN_ALREADY_USED,
            );

        }

        if ($verification->isExpired()) {

            return new ResidentMatchResponse(
                false,
                ResidentMatchResult::TOKEN_EXPIRED->message(),
                ResidentMatchResult::TOKEN_EXPIRED,
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Find Identity Candidates
        |--------------------------------------------------------------------------
        */

        $candidates = Resident::query()

            ->with([
                'barangay',
                'household',
            ])

            ->where(
                'barangay_id',
                $data['barangay_id']
            )

            ->whereHas('household', function ($query) use ($data) {

                $query

                    ->where(
                        'household_no',
                        $data['household_no']
                    )

                    ->where(
                        'barangay_id',
                        $data['barangay_id']
                    );

            })

            ->whereDate(
                'date_of_birth',
                $data['date_of_birth']
            )

            ->where(
                'sex',
                $data['sex']
            )

            ->get()

            ->filter(function (Resident $resident) use ($data) {

                return

                    Str::lower(trim($resident->first_name)) ===
                    Str::lower(trim($data['first_name']))

                    &&

                    Str::lower(trim($resident->last_name)) ===
                    Str::lower(trim($data['last_name']))

                    &&

                    Str::lower(trim($resident->middle_name ?? '')) ===
                    Str::lower(trim($data['middle_name'] ?? ''))

                    &&

                    Str::lower(trim($resident->ext_name ?? '')) ===
                    Str::lower(trim($data['ext_name'] ?? ''));

            })

            ->values();

        /*
        |--------------------------------------------------------------------------
        | No Matching Resident
        |--------------------------------------------------------------------------
        */

        if ($candidates->isEmpty()) {

            return new ResidentMatchResponse(
                false,
                ResidentMatchResult::NOT_FOUND->message(),
                ResidentMatchResult::NOT_FOUND,
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Multiple Matching Residents
        |--------------------------------------------------------------------------
        */

        if ($candidates->count() > 1) {

            return new ResidentMatchResponse(
                false,
                ResidentMatchResult::FOR_VERIFICATION->message(),
                ResidentMatchResult::FOR_VERIFICATION,
                reason: 'multiple_matches',
            );

        }

        $resident = $candidates->first();

        /*
        |--------------------------------------------------------------------------
        | Verify Contact Information
        |--------------------------------------------------------------------------
        */

        $contactMatches = match ($verification->channel) {

            VerificationChannel::EMAIL =>

                strtolower(trim($resident->email_address ?? '')) ===
                strtolower(trim($verification->recipient)),

            VerificationChannel::SMS =>

                trim($resident->mobile_no ?? '') ===
                trim($verification->recipient),

        };

        if (! $contactMatches) {

            return new ResidentMatchResponse(
                false,
                'Your verified contact information does not match the contact information on your resident record. You may request a contact correction.',
                ResidentMatchResult::FOR_VERIFICATION,
                resident: $resident,
                verification: $verification,
                reason: 'contact_mismatch',
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Already Registered?
        |--------------------------------------------------------------------------
        */

        if (
            User::withTrashed()
                ->where('resident_id', $resident->id)
                ->exists()
        ) {

            return new ResidentMatchResponse(

                false,

                ResidentMatchResult::ALREADY_REGISTERED->message(),
                ResidentMatchResult::ALREADY_REGISTERED,

                resident: $resident,

                verification: $verification,

            );

        }

        /*
        |--------------------------------------------------------------------------
        | Success
        |--------------------------------------------------------------------------
        */

        return new ResidentMatchResponse(

            true,

            ResidentMatchResult::MATCHED->message(),
            ResidentMatchResult::MATCHED,

            resident: $resident,

            verification: $verification,

        );
    }
}
