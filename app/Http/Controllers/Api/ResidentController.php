<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Resident\ResidentIndexRequest;
use App\Http\Requests\Resident\StoreResidentRequest;
use App\Http\Requests\Resident\UpdateResidentRequest;
use App\Http\Requests\Resident\ResidentRegistrationIndexRequest;
use App\Http\Requests\Resident\UpdateResidentHouseholdRequest;
use App\Http\Requests\Resident\RejectResidentRegistrationRequest;
use App\Http\Requests\Resident\RejectResidentContactUpdateRequest;
use App\Http\Resources\Resident\ResidentCollection;
use App\Http\Resources\Resident\ResidentResource;
use App\Jobs\SendResidentContactUpdateSms;
use App\Models\Resident;
use App\Models\ResidentContactUpdateRequest as ContactUpdateRequest;
use App\Notifications\ResidentRegistrationApprovedInApp;
use App\Notifications\ResidentRegistrationRejectedInApp;
use App\Notifications\ResidentContactUpdateDecision;
use App\Services\ResidentService;
use App\Services\Sms\Factories\SmsGatewayFactory;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

class ResidentController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected ResidentService $service
    ) {}

    public function index(ResidentIndexRequest $request)
    {
        $residents = $this->service->paginate(

            $request->validated()

        );

        return $this->paginated(

            $residents,

            new ResidentCollection($residents),

            'Residents retrieved successfully.'

        );
    }

    public function store(StoreResidentRequest $request)
    {
        $user = $this->service->store(

            $request->validated()

        );

        return $this->success(

            new ResidentResource($user),

            'Resident created successfully.'

        );
    }

    public function show(Resident $resident)
    {
        return $this->success(

            new ResidentResource(

                $this->service->show($resident)

            )

        );
    }

    public function update(UpdateResidentRequest $request, Resident $resident)
    {
        $resident = $this->service->update(

            $resident,

            $request->validated()

        );

        return $this->success(

            new ResidentResource($resident),

            'Resident updated successfully.'

        );
    }

    public function availableResidentsForUser(Request $request)
    {
        $request->validate([

            'barangay_id' => [
                'required',
                'integer',
                'exists:barangays,id',
            ],

        ]);


        return $this->success(
            $this->service->availableResidentsForUser(
                $request->integer(
                    'barangay_id'
                )
            ),

            'Residents retrieved successfully.'
        );
    }

    public function availableForWalkIn(Request $request)
    {
        $user = $request->user();

        if (!$user->barangay_id) {
            return $this->error(
                'Your account is not assigned to a barangay.',
                403
            );
        }

        $validated = $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:100',
            ],
        ]);

        return $this->success(
            $this->service->availableResidentsForWalkIn(
                $user->barangay_id,
                $validated['search'] ?? null
            ),
            'Residents retrieved successfully.'
        );
    }

    public function residentRegistrations(ResidentRegistrationIndexRequest $request)
    {
        $residents = $this->service->residentRegistrations(
            $request->validated()
        );

        return $this->paginated(

            $residents,

            new ResidentCollection($residents),

            'Residents retrieved successfully.'

        );
    }

    public function updateResidentHousehold(
        UpdateResidentHouseholdRequest $request,
        Resident $resident
    ) {
        $resident = $this->service->updateHouseholdResident(
            $resident,
            $request->validated()
        );

        // Ensure assigned household is available for the notification.
        $resident->load('household');

        /*
        |--------------------------------------------------------------------------
        | Send Approval In-App Notification
        |--------------------------------------------------------------------------
        */

        try {
            $resident->user?->notify(
                new ResidentRegistrationApprovedInApp($resident)
            );
        } catch (Throwable $e) {
            report($e);
        }

        return $this->success(
            new ResidentResource($resident),
            'Resident updated successfully.'
        );
    }

    public function rejectResidentRegistration(
        RejectResidentRegistrationRequest $request,
        Resident $resident
    ) {
        $data = $request->validated();

        $resident = $this->service->rejectHouseholdResident(
            $resident,
            $request->validated()['rejection_reason']
        );

        // Send In-App Notification
        try {
            $resident->user?->notify(
                new ResidentRegistrationRejectedInApp(
                    $resident,
                    $data['rejection_reason']
                )
            );
        } catch (Throwable $e) {
            report($e);
        }

        return $this->success(
            new ResidentResource($resident),
            'Resident registration rejected successfully.'
        );
    }

    public function demographicResidents(Request $request)
    {
        $user = $request->user();

        if (
            !$user->hasAnyRole([
                'Chairperson',
                'Secretary',
            ]) ||
            !$user->barangay_id
        ) {
            return $this->error(
                'You are not authorized to view demographic resident records.',
                403
            );
        }

        $filters = $request->validate([
            'sector_code' => [
                'nullable',
                'string',
                'exists:sectors,sector_code',
            ],
            'sex' => [
                'nullable',
                'in:male,female',
            ],

            'age_group' => [
                'nullable',
                'in:0_5,6_12,13_17,18_24,25_34,35_44,45_59,60_plus',
            ],
            'highest_educ_attainment' => [
                'nullable',
                'string',
            ],
            'civil_status' => [
                'nullable',
                'in:single,married,common_law,widowed,divorced,separated,annulled,unknown,not_specified',
            ],

            'blood_type' => [
                'nullable',
                'in:A+,O+,B+,AB+,A-,O-,B-,AB-,Unknown,not_specified',
            ],

            'voter_category' => [
                'nullable',
                'in:registered,not_registered',
            ],

            'govt_asst_progam' => [
                'nullable',
                'in:4ps,tupad,slp,others,not_specified',
            ],
            'registration_status' => [
                'nullable',
                'in:registered,unregistered',
            ],
            'search' => [
                'nullable',
                'string',
                'max:100',
            ],
            'sort' => [
                'nullable',
                'in:last_name,first_name',
            ],
            'direction' => [
                'nullable',
                'in:asc,desc',
            ],
            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        $residents = $this->service->paginateForDemographics(
            $filters,
            $user->barangay_id
        );

        return $this->paginated(
            $residents,
            new ResidentCollection($residents),
            'Demographic residents retrieved successfully.'
        );
    }

    public function demographicResidentsForPrint(Request $request)
    {
        $user = $request->user();

        if (
            ! $user->hasAnyRole([
                'Chairperson',
                'Secretary',
            ]) ||
            ! $user->barangay_id
        ) {
            return $this->error(
                'You are not authorized to print demographic resident records.',
                403
            );
        }

        $residents = $this->service->getDemographicResidentsForPrint(
            $user->barangay_id
        );

        return ResidentResource::collection($residents);
    }

    public function contactUpdateRequests(Request $request)
    {
        $filters = $request->validate([
            'status' => [
                'nullable',
                'in:pending,approved,rejected',
            ],
            'search' => [
                'nullable',
                'string',
                'max:100',
            ],
            'per_page' => [
                'nullable',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        $requests = $this->service->contactUpdateRequests($filters);

        $requests->through(
            fn ($item) => $this->formatContactUpdateRequest($item)
        );

        return $this->paginated(
            $requests,
            $requests,
            'Contact-correction requests retrieved successfully.'
        );
    }

    public function approveContactUpdateRequest(
        ContactUpdateRequest $contactUpdateRequest
    ) {
        $contactUpdateRequest = $this->service->approveContactUpdateRequest(
            $contactUpdateRequest
        );

        $this->sendContactUpdateDecisionNotification(
            $contactUpdateRequest,
            true
        );

        return $this->success(
            $this->formatContactUpdateRequest($contactUpdateRequest),
            'Resident contact information updated successfully.'
        );
    }

    public function rejectContactUpdateRequest(
        RejectResidentContactUpdateRequest $request,
        ContactUpdateRequest $contactUpdateRequest
    ) {
        $rejectionReason = $request->validated()['rejection_reason'];

        $contactUpdateRequest = $this->service->rejectContactUpdateRequest(
            $contactUpdateRequest,
            $rejectionReason
        );

        $this->sendContactUpdateDecisionNotification(
            $contactUpdateRequest,
            false,
            $rejectionReason
        );

        return $this->success(
            $this->formatContactUpdateRequest($contactUpdateRequest),
            'Contact-correction request rejected successfully.'
        );
    }

    private function formatContactUpdateRequest(
        ContactUpdateRequest $contactRequest
    ): array {
        $resident = $contactRequest->resident;

        return [
            'id' => $contactRequest->id,
            'resident' => [
                'id' => $resident->id,
                'full_name' => $resident->full_name,
                'household_no' => $resident->household?->household_no,
                'barangay_id' => $resident->barangay_id,
            ],
            'contact_type' => $contactRequest->contact_type,
            'current_contact' => $contactRequest->current_contact,
            'requested_contact' => $contactRequest->requested_contact,
            'status' => $contactRequest->status,
            'rejection_reason' => $contactRequest->rejection_reason,
            'reviewed_by' => $contactRequest->reviewer?->name,
            'reviewed_at' => $contactRequest->reviewed_at?->toIso8601String(),
            'created_at' => $contactRequest->created_at?->toIso8601String(),
        ];
    }

    private function sendContactUpdateDecisionNotification(
        ContactUpdateRequest $contactRequest,
        bool $approved,
        ?string $rejectionReason = null
    ): void {
        try {
            $recipient = $contactRequest->requested_contact;

            if ($contactRequest->contact_type === 'email') {
                Notification::route('mail', $recipient)->notify(
                    new ResidentContactUpdateDecision(
                        $contactRequest->contact_type,
                        $recipient,
                        $approved,
                        $rejectionReason
                    )
                );

                return;
            }

            if ($contactRequest->contact_type === 'mobile') {
                $message = $approved
                    ? 'Your BOAConnect contact correction request has been approved. You may now continue your resident registration using your corrected mobile number.'
                    : 'Your BOAConnect contact correction request has been rejected. Reason: ' .
                        ($rejectionReason ?? 'No reason provided.');

                SendResidentContactUpdateSms::dispatch(
                    $this->normalizeSmsRecipient($recipient),
                    $message
                );
            }
        } catch (Throwable $e) {
            // Notification failure must not undo the Secretary's decision.
            report($e);
        }
    }

    private function normalizeSmsRecipient(string $recipient): string
    {
        $digits = preg_replace('/\D+/', '', $recipient);

        if (str_starts_with($digits, '09')) {
            return '63' . substr($digits, 1);
        }

        if (str_starts_with($digits, '9')) {
            return '63' . $digits;
        }

        if (str_starts_with($digits, '639')) {
            return $digits;
        }

        throw new \InvalidArgumentException(
            'Invalid Philippine mobile number.'
        );
    }

}
