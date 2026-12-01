<?php

namespace App\Services\ResidentAuth;

use App\Models\Resident;
use App\Models\User;
use App\Models\VerificationCode;
use App\Models\ResidentContactUpdateRequest as ContactUpdateRequest;

use App\Enums\ResidentMatchResult;
use App\Enums\VerificationChannel;
use App\Enums\VerificationPurpose;

use App\Notifications\ResidentContactUpdateRequestSubmittedInApp;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ResidentContactUpdateService
{
    public function __construct(
        protected ResidentMatchingService $matching
    ) {}

    public function submit(array $data): ContactUpdateRequest
    {
        return DB::transaction(function () use ($data) {

            /*
            |--------------------------------------------------------------------------
            | Lock Original Registration Verification
            |--------------------------------------------------------------------------
            */

            $registrationVerification = VerificationCode::query()
                ->where(
                    'verification_token',
                    $data['verification_token']
                )
                ->lockForUpdate()
                ->first();

            if (
                ! $registrationVerification ||
                $registrationVerification->purpose !== VerificationPurpose::REGISTER ||
                ! $registrationVerification->isVerified() ||
                $registrationVerification->isConsumed() ||
                $registrationVerification->isExpired()
            ) {
                throw ValidationException::withMessages([
                    'verification_token' =>
                        'Your registration verification is invalid or has expired. Please verify your contact again.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Match Existing Resident
            |--------------------------------------------------------------------------
            */

            $match = $this->matching->match($data);

            // A correction request is only allowed when the identity
            // matches exactly one resident but the original contact differs.
            if (
                $match->result !== ResidentMatchResult::FOR_VERIFICATION ||
                ! $match->resident
            ) {
                throw ValidationException::withMessages([
                    'verification_token' => $match->message,
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Lock Matched Resident
            |--------------------------------------------------------------------------
            */

            $resident = Resident::query()
                ->whereKey($match->resident->id)
                ->lockForUpdate()
                ->first();

            if (! $resident) {
                throw ValidationException::withMessages([
                    'resident' => 'The resident record could not be found.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Revalidate Resident Match
            |--------------------------------------------------------------------------
            */

            $confirmedMatch = $this->matching->match($data);

            if (
                $confirmedMatch->result !== ResidentMatchResult::FOR_VERIFICATION ||
                ! $confirmedMatch->resident ||
                (int) $confirmedMatch->resident->id !== (int) $resident->id
            ) {
                throw ValidationException::withMessages([
                    'verification_token' =>
                        'Your resident information could not be verified. Please try again.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Reject Existing Accounts
            |--------------------------------------------------------------------------
            */

            if (
                User::withTrashed()
                    ->where('resident_id', $resident->id)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'resident' =>
                        'This resident already has a BOAConnect account. Please use the existing account recovery or profile update process.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Find Proposed Contact Verification
            |--------------------------------------------------------------------------
            */

            $contactPurpose = $data['contact_type'] === 'email'
                ? VerificationPurpose::CHANGE_EMAIL
                : VerificationPurpose::CHANGE_MOBILE;

            $contactChannel = $data['contact_type'] === 'email'
                ? VerificationChannel::EMAIL
                : VerificationChannel::SMS;

            $contactVerification = VerificationCode::query()
                ->where(
                    'verification_token',
                    $data['contact_verification_token']
                )
                ->lockForUpdate()
                ->first();

            if (
                ! $contactVerification ||
                $contactVerification->purpose !== $contactPurpose ||
                $contactVerification->channel !== $contactChannel ||
                ! $contactVerification->isUsable()
            ) {
                throw ValidationException::withMessages([
                    'contact_verification_token' =>
                        'The proposed contact has not been successfully verified, or its verification has expired.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Confirm Verified Recipient
            |--------------------------------------------------------------------------
            */

            $requestedContact = $data['requested_contact'];

            $recipientMatches = $data['contact_type'] === 'email'
                ? strtolower(trim($contactVerification->recipient)) === $requestedContact
                : trim($contactVerification->recipient) === $requestedContact;

            if (! $recipientMatches) {
                throw ValidationException::withMessages([
                    'contact_verification_token' =>
                        'The verified contact does not match the proposed contact.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Determine Existing Contact
            |--------------------------------------------------------------------------
            */

            $contactColumn = $data['contact_type'] === 'email'
                ? 'email_address'
                : 'mobile_no';

            $currentContact = $resident->{$contactColumn};

            if (
                $data['contact_type'] === 'email'
                    ? strtolower(trim($currentContact ?? '')) === $requestedContact
                    : trim($currentContact ?? '') === $requestedContact
            ) {
                throw ValidationException::withMessages([
                    'requested_contact' =>
                        'The proposed contact is already registered on this resident record.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Check Contact Availability
            |--------------------------------------------------------------------------
            */

            $this->ensureContactAvailability(
                $data['contact_type'],
                $requestedContact,
                $resident->id,
            );

            /*
            |--------------------------------------------------------------------------
            | Check Existing Pending Request
            |--------------------------------------------------------------------------
            */

            $hasPendingRequest = ContactUpdateRequest::query()
                ->where('resident_id', $resident->id)
                ->where('status', 'pending')
                ->exists();

            if ($hasPendingRequest) {
                throw ValidationException::withMessages([
                    'contact_update' =>
                        'You already have a pending contact-correction request. Please wait for the Secretary to review it.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Create Request
            |--------------------------------------------------------------------------
            */

            $contactRequest = ContactUpdateRequest::create([
                'resident_id' => $resident->id,
                'contact_type' => $data['contact_type'],
                'current_contact' => $currentContact,
                'requested_contact' => $requestedContact,
                'registration_verification_code_id' => $registrationVerification->id,
                'contact_verification_code_id' => $contactVerification->id,
                'status' => 'pending',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Notify Barangay Secretary
            |--------------------------------------------------------------------------
            */

            $secretaries = User::query()
                ->where('barangay_id', $resident->barangay_id)
                ->whereNull('deleted_at')
                ->where('is_active', true)
                ->role('Secretary')
                ->get();

            foreach ($secretaries as $secretary) {
                $secretary->notify(
                    new ResidentContactUpdateRequestSubmittedInApp($contactRequest)
                );
            }

            return $contactRequest;
        });
    }

    /**
     * Ensure the proposed contact is not assigned to another person.
     */
    protected function ensureContactAvailability(
        string $contactType,
        string $contact,
        int $exceptResidentId
    ): void {
        $residentColumn = $contactType === 'email'
            ? 'email_address'
            : 'mobile_no';

        $userColumn = $contactType === 'email'
            ? 'email'
            : 'mobile_number';

        $residentExists = Resident::query()
            ->where($residentColumn, $contact)
            ->where('id', '!=', $exceptResidentId)
            ->exists();

        if ($residentExists) {
            throw ValidationException::withMessages([
                'requested_contact' =>
                    'This contact information is already registered to another resident or BOAConnect account.',
            ]);
        }

        $userExists = User::withTrashed()
            ->where($userColumn, $contact)
            ->exists();

        if ($userExists) {
            throw ValidationException::withMessages([
                'requested_contact' =>
                    'This contact information is already registered to another resident or BOAConnect account.',
            ]);
        }
    }
}
