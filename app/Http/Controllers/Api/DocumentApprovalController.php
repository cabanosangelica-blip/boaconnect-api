<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

use App\Http\Requests\DocumentRequest\ApproveDocumentRequest;
use App\Http\Requests\DocumentRequest\RejectDocumentRequest;
use App\Http\Requests\DocumentRequest\ReviewDocumentRequest;

use App\Http\Resources\DocumentRequestResource;

use App\Models\DocumentRequest;
use App\Notifications\DocumentRequest\DocumentRequestApprovedInApp;
use App\Notifications\DocumentRequest\DocumentRequestRejectedInApp;

use App\Services\DocumentRequest\DocumentApprovalService;

use Illuminate\Http\Request;
use Throwable;

class DocumentApprovalController extends Controller
{
    public function __construct(
        protected DocumentApprovalService $approval,
    ) {
    }

    /**
     * Approve a document request currently under review.
     */
    public function approve(
        ApproveDocumentRequest $request,
        int $documentRequest,
    ): DocumentRequestResource {
        $document = DocumentRequest::findOrFail(
            $documentRequest
        );

        $document = $this->approval->approve(
            request: $document,
            user: $request->user(),
            remarks: $request->input('remarks'),
        );

        try {
            $document->loadMissing('resident.user');

            $document->resident?->user?->notify(
                new DocumentRequestApprovedInApp($document)
            );
        } catch (Throwable $e) {
            report($e);
        }

        return new DocumentRequestResource(
            $document
        );
    }

    // for-signature
    public function forSignature(
        Request $request,
        int $documentRequest,
    ): DocumentRequestResource {

        $document =
            DocumentRequest::query()
                ->findOrFail(
                    $documentRequest
                );

        $document =
            $this->approval->forSignature(
                request: $document,
                user: $request->user(),
            );

        return new DocumentRequestResource(
            $document
        );
    }

    /**
     * Reject a document request currently under review.
     */
    public function reject(
        RejectDocumentRequest $request,
        int $documentRequest,
    ): DocumentRequestResource {
        $document = DocumentRequest::findOrFail(
            $documentRequest
        );

        $document = $this->approval->reject(
            request: $document,
            user: $request->user(),
            remarks: $request->string(
                'remarks'
            )->toString(),
        );

        try {
            $document->loadMissing('resident.user');

            $document->resident?->user?->notify(
                new DocumentRequestRejectedInApp($document)
            );
        } catch (Throwable $e) {
            report($e);
        }

        return new DocumentRequestResource(
            $document
        );
    }
}
