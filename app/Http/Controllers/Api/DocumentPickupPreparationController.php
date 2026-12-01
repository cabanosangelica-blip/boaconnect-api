<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\DocumentFileResource;
use App\Models\DocumentRequest;
use App\Services\DocumentRequest\DocumentSignatureService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class DocumentPickupPreparationController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected DocumentSignatureService $signature,
    ) {
    }

    public function store(
        Request $request,
        DocumentRequest $documentRequest,
    ) {
        $file = $this->signature->generatePickupDocument(
            request: $documentRequest,
            user: $request->user(),
        );

        return $this->success(
            new DocumentFileResource($file),
            'Pickup document generated successfully.',
        );
    }

    public function confirmManualSignature(
        Request $request,
        DocumentRequest $documentRequest,
    ) {
        $document = $this->signature->confirmManualSignature(
            request: $documentRequest,
            user: $request->user(),
        );

        return $this->success(
            [
                'id' => $document->id,
                'status' => $document->status->value,
                'signed_at' => $document->signed_at,
                'signed_by' => $document->signed_by,
            ],
            'Physical signature confirmed successfully.',
        );
    }
}
