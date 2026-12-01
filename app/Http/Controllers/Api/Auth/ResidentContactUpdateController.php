<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResidentContactUpdateRequest;
use App\Services\ResidentAuth\ResidentContactUpdateService;
use Illuminate\Http\Request;

class ResidentContactUpdateController extends Controller
{
    public function __construct(
        protected ResidentContactUpdateService $service
    ) {}

    public function __invoke(ResidentContactUpdateRequest $request)
    {
        $contactRequest = $this->service->submit(
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Your contact-correction request has been submitted successfully. Please wait for the Secretary to review your request.',
            'request' => [
                'id' => $contactRequest->id,
                'contact_type' => $contactRequest->contact_type,
                'requested_contact' => $contactRequest->requested_contact,
                'status' => $contactRequest->status,
                'created_at' => $contactRequest->created_at?->toIso8601String(),
            ],
        ], 201);
    }
}
