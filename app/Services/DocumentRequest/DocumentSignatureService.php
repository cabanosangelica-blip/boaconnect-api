<?php

namespace App\Services\DocumentRequest;

use App\Constants\Roles;
use App\Enums\DocumentDeliveryMethod;
use App\Enums\DocumentRequestStatus;
use App\Jobs\CreateDocumentBlockchainAnchor;

use App\Models\DocumentFile;
use App\Models\DocumentRequest;
use App\Models\User;

use App\Models\UserSigningCertificate;
use App\Notifications\DocumentRequest\DocumentReadyForReleaseInApp;
use App\Services\SigningCertificate\PnpkiPdfVerificationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class DocumentSignatureService
{
    public function __construct(
        protected DocumentGenerationService $generation,
        protected DocumentVerificationService $verification,
        protected DocumentQrCodeService $qrCode,
        protected DocumentAuthorizationService $authorization,
        protected PnpkiPdfVerificationService $pnpkiVerifier,
        protected DocumentNumberService $documentNumberService,
    ) {
    }

    /**
     * Generate and store an unsigned PDF for a pickup request.
     *
     * The request remains FOR_SIGNATURE until the physical
     * signature has been confirmed.
     */
    public function generatePickupDocument(
        DocumentRequest $request,
        User $user,
    ): DocumentFile {

        $this->authorization->authorizeGeneratePickupDocument(
            $user,
            $request,
        );

        return DB::transaction(function () use (
            $request,
            $user,
        ) {
            $request = $this->lockRequest($request);

            $this->authorization->authorizeGeneratePickupDocument(
                $user,
                $request,
            );

            if (! $request->isPickup()) {
                throw ValidationException::withMessages([
                    'delivery_method' =>
                        'Manual signature preparation is only available for pickup requests.',
                ]);
            }

            $this->validateRequest($request);

            $request->loadMissing([
                'documentType',
                'documentTemplate',
                'resident',
                'requestedFor.household',
                'barangay',
                'fields.documentTypeField',
            ]);

            if (! $request->documentTemplate) {
                throw ValidationException::withMessages([
                    'template' =>
                        'No document template has been configured.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Find the active Chairperson
            |--------------------------------------------------------------------------
            */

            $chairpersons = User::query()
                ->where('barangay_id', $request->barangay_id)
                ->where('is_active', true)
                ->whereHas('roles', function ($query) {
                    $query->where('name', Roles::CHAIRPERSON);
                })
                ->get();

            if ($chairpersons->count() !== 1) {
                throw ValidationException::withMessages([
                    'chairperson' =>
                        'Exactly one active Chairperson must be assigned to this barangay before generating the document.',
                ]);
            }

            $chairperson = $chairpersons->first();

            /*
            |--------------------------------------------------------------------------
            | Reuse an existing generated pickup document
            |--------------------------------------------------------------------------
            */

            $uuid = $this->getVerificationUuid($request);

            $existingFile = $request->files()
                ->where('uuid', $uuid)
                ->first();

            if ($existingFile) {
                if (! $existingFile->exists()) {
                    throw ValidationException::withMessages([
                        'document' =>
                            'The previously generated document file could not be found. Please contact the administrator.',
                    ]);
                }

                return $existingFile;
            }

            /*
            |--------------------------------------------------------------------------
            | Assign document signing date
            |--------------------------------------------------------------------------
            */

            if (! $request->document_signing_date) {
                $request->document_signing_date = today();
            }

            /*
            |--------------------------------------------------------------------------
            | Generate verification QR
            |--------------------------------------------------------------------------
            */

            $verificationUrl = $this->verification->url($uuid);

            $verificationQr = $this->qrCode->generate(
                $verificationUrl
            );

            /*
            |--------------------------------------------------------------------------
            | Generate unsigned PDF
            |--------------------------------------------------------------------------
            |
            | No signer is supplied. The Chairperson's name is
            | displayed, but their stored signature image is not
            | embedded in the PDF.
            |
            */

            $pdf = $this->generation->generate(
                request: $request,
                signer: null,
                verificationQr: $verificationQr,
                signerName: $chairperson->name,
            );

            /*
            |--------------------------------------------------------------------------
            | Store document
            |--------------------------------------------------------------------------
            */

            $file = $this->storeDocument(
                request: $request,
                user: $user,
                contents: $pdf,
                uuid: $uuid,
            );

            /*
            |--------------------------------------------------------------------------
            | Record document generation
            |--------------------------------------------------------------------------
            */

            $request->markGenerated($user);
            $request->save();

            return $file->fresh([
                'documentRequest',
            ]);
        });
    }

    /**
     * Generate, sign, and finalize a document request.
     */
    public function sign(
        DocumentRequest $request,
        User $user,
    ): DocumentFile {

        $this->authorizeSigner($user);

        $file = DB::transaction(
            function () use (
                $request,
                $user,
            ) {

                $request =
                    $this->lockRequest(
                        $request
                    );

                $this->validateRequest(
                    $request
                );

                $this->validateSignature(
                    $user
                );

                $request->loadMissing([
                    'documentType',
                    'resident',
                    'requestedFor',
                    'barangay',
                ]);

                $this->documentNumberService->ensure($request);

                /*
                |--------------------------------------------------------------------------
                | Mark as generating
                |--------------------------------------------------------------------------
                */

                $request->markGenerating();
                $request->save();

                /*
                |--------------------------------------------------------------------------
                | Generate final signed PDF
                |--------------------------------------------------------------------------
                |
                | The Blade template receives the Chairperson's
                | signature as a base64 image.
                |
                */

                $fileUuid = $this->getVerificationUuid($request);

                $verificationUrl =
                    $this->verification->url(
                        $fileUuid
                    );

                $verificationQr =
                    $this->qrCode->generate(
                        $verificationUrl
                    );

                $signedPdf =
                    $this->generation->generate(
                        request: $request,
                        signer: $user,
                        verificationQr: $verificationQr,
                    );
                
                $request->markGenerated($user);
                $request->sign($user);

                /*
                |--------------------------------------------------------------------------
                | Store final document
                |--------------------------------------------------------------------------
                */

                $file =
                    $this->storeDocument(
                        request: $request,
                        user: $user,
                        contents: $signedPdf,
                        uuid: $fileUuid,
                    );

                /*
                |--------------------------------------------------------------------------
                | Mark ready for release
                |--------------------------------------------------------------------------
                */

                $request->markReadyForRelease();
                $request->save();

                $request->logs()->create([
                    'status' =>
                        DocumentRequestStatus::READY_FOR_RELEASE,

                    'remarks' =>
                        'Document was signed by the Chairperson and is ready for release.',

                    'performed_by' =>
                        $user->id,
                ]);

                return $file->fresh([
                    'documentRequest',
                ]);
            }
        );

        $this->notifyDocumentReadyForRelease($file->documentRequest);

        CreateDocumentBlockchainAnchor::dispatch($file->id);

        return $file;
    }

    /**
     * Only the Chairperson can sign documents.
     */
    protected function authorizeSigner(
        User $user
    ): void {

        if (! $user->hasRole(
            Roles::CHAIRPERSON
        )) {

            throw ValidationException::withMessages([
                'user' =>
                    'Only the Chairperson can sign documents.',
            ]);
        }
    }

    /**
     * Validate request status.
     */
    protected function validateRequest(
        DocumentRequest $request
    ): void {

        if (! $request->isForSignature()) {

            throw ValidationException::withMessages([
                'status' =>
                    'This document request is not awaiting signature.',
            ]);
        }
    }

    /**
     * Validate Chairperson signature.
     */
    protected function validateSignature(
        User $user
    ): void {

        if (! $user->signature_path) {

            throw ValidationException::withMessages([
                'signature' =>
                    'You must upload your signature before signing documents.',
            ]);
        }

        $disk = $this->disk();

        if (! Storage::disk($disk)->exists(
            $user->signature_path
        )) {

            throw ValidationException::withMessages([
                'signature' =>
                    'Your signature file could not be found.',
            ]);
        }
    }
    
    /**
     * Upload and finalize a PNPKI-signed document.
     */
    public function uploadSignedDocument(
        DocumentRequest $request,
        User $user,
        UploadedFile $file,
    ): DocumentFile {
        $this->authorization->authorizeSignDocument(
            $user,
            $request,
        );

        $contents = file_get_contents($file->getRealPath());

        if (
            $contents === false ||
            preg_match('/%PDF-\d\.\d/', substr($contents, 0, 1024)) !== 1
        ) {
            throw ValidationException::withMessages([
                'signed_document' => 'The uploaded file is not a valid PDF.',
            ]);
        }

        // Retrieve the active signing certificate of the Chairperson.
        $certificate = UserSigningCertificate::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->get()
            ->first(fn (UserSigningCertificate $item) =>
                $item->isActive()
            );

        if (! $certificate) {
            throw ValidationException::withMessages([
                'signed_document' => 'You do not have an active PNPKI signing certificate.',
            ]);
        }

        // Verify the registered public certificate still exists.
        if (! Storage::disk('local')->exists($certificate->certificate_path)) {
            throw ValidationException::withMessages([
                'signed_document' => 'Your registered signing certificate could not be found.',
            ]);
        }

        // Cryptographically validate the uploaded PDF.
        $verification = $this->pnpkiVerifier->verify(
            pdfPath: $file->getRealPath(),
            expectedFingerprint: $certificate->fingerprint_sha256,
            registeredCertificatePath: Storage::disk('local')->path(
                $certificate->certificate_path
            ),
        );

        if (($verification['valid'] ?? false) !== true) {
            throw ValidationException::withMessages([
                'signed_document' => $verification['message']
                    ?? 'The PNPKI digital signature verification failed.',
            ]);
        }

        $storedFile = DB::transaction(function () use (
            $request,
            $user,
            $contents,
            $certificate,
        ) {
            $request = $this->lockRequest($request);

            $this->validateRequest($request);

            $this->authorization->authorizeSignDocument(
                $user,
                $request,
            );

            // Lock and recheck the certificate before finalizing.
            $certificate = UserSigningCertificate::query()
                ->whereKey($certificate->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $certificate->isActive()) {
                throw ValidationException::withMessages([
                    'signed_document' => 'Your signing certificate is no longer active.',
                ]);
            }

            $request->loadMissing([
                'documentType',
                'resident',
                'requestedFor',
                'barangay',
            ]);

            $this->documentNumberService->ensure($request);

            $uuid = $this->getVerificationUuid($request);

            $documentFile = $this->storeDocument(
                request: $request,
                user: $user,
                contents: $contents,
                uuid: $uuid,
            );

            $request->markGenerated($user);
            $request->sign($user);
            $request->markReadyForRelease();
            $request->save();

            $request->logs()->create([
                'status' => DocumentRequestStatus::READY_FOR_RELEASE,
                'remarks' => 'Document digitally signed and uploaded. PNPKI signature verification passed.',
                'performed_by' => $user->id,
            ]);

            return $documentFile->fresh(['documentRequest']);
        });

        $this->notifyDocumentReadyForRelease(
            $storedFile->documentRequest
        );

        // Anchor only the verified, finalized document.
        CreateDocumentBlockchainAnchor::dispatch($storedFile->id);

        return $storedFile;
    }

    /**
     * Store the final signed PDF.
     */
    protected function storeDocument(
        DocumentRequest $request,
        User $user,
        string $contents,
        string $uuid,
    ): DocumentFile {

        $disk = $this->disk();

        $filename = sprintf(
            '%s-%s.pdf',
            $request->request_no,
            Str::slug(
                $request->documentType->name
            )
        );

        $path = sprintf(
            'documents/%s/%s/%s',
            $request->request_no,
            $uuid,
            $filename
        );

        Storage::disk($disk)->put(
            $path,
            $contents
        );

        return $request->files()->create([
            'uuid' => $uuid,

            'disk' => $disk,

            'path' => $path,

            'filename' => $filename,

            'mime_type' => 'application/pdf',

            'size' =>
                Storage::disk($disk)->size(
                    $path
                ),

            'checksum' =>
                hash(
                    'sha256',
                    $contents
                ),

            'created_by' =>
                $user->id,
        ]);
    }

    /**
     * Lock the request to prevent double signing.
     */
    protected function lockRequest(
        DocumentRequest $request
    ): DocumentRequest {

        return DocumentRequest::query()
            ->whereKey($request->id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    protected function disk(): string
    {
        return config(
            'filesystems.document_disk',
            'local'
        );
    }

    /**
     * Get or create the document verification UUID.
     */
    protected function getVerificationUuid(
        DocumentRequest $request
    ): string {

        if (! $request->verification_uuid) {
            $request->verification_uuid = (string) Str::uuid();
            $request->save();
        }

        return $request->verification_uuid;
    }

    protected function notifyDocumentReadyForRelease(
        ?DocumentRequest $document
    ): void {
        if (! $document) {
            return;
        }

        try {
            $document->loadMissing('resident.user');

            $document->resident?->user?->notify(
                new DocumentReadyForReleaseInApp($document)
            );
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function confirmManualSignature(
        DocumentRequest $request,
        User $user
    ): DocumentRequest {
        $this->authorization->authorizeGeneratePickupDocument(
            $user,
            $request
        );

        $request = DB::transaction(function () use ($request, $user) {
            $request = $this->lockRequest($request);

            // Only pickup documents can use manual signature confirmation.
            if (!$request->isPickup()) {
                throw ValidationException::withMessages([
                    'document_request' => [
                        'Manual signature confirmation is only allowed for pickup documents.',
                    ],
                ]);
            }

            // The request must still be awaiting signature.
            $this->validateRequest($request);

            // Recheck authorization after acquiring the lock.
            $this->authorization->authorizeGeneratePickupDocument(
                $user,
                $request
            );

            // Retrieve the latest generated document file.
            $file = $request->files()
                ->latest('id')
                ->first();

            if (!$file || !$file->exists()) {
                throw ValidationException::withMessages([
                    'document_request' => [
                        'The pickup document must be generated before confirming its physical signature.',
                    ],
                ]);
            }

            // Verify that the stored document still matches its recorded checksum.
            $contents = Storage::disk($file->disk)->get($file->path);

            $actualChecksum = hash('sha256', $contents);

            if (
                !$file->checksum ||
                !hash_equals($file->checksum, $actualChecksum)
            ) {
                throw ValidationException::withMessages([
                    'document_request' => [
                        'The generated document failed its integrity check.',
                    ],
                ]);
            }

            $role = $user->getRoleNames()->implode(', ');

            // Record who confirmed the physical signature and when.
            $request->sign($user);
            $request->markReadyForRelease();
            $request->save();

            $request->logs()->create([
                'status' => DocumentRequestStatus::READY_FOR_RELEASE,
                'remarks' => implode("\n", [
                    'Manual physical signature confirmed.',
                    "Confirmed by role: {$role}",
                    "Document file: {$file->filename}",
                    "Document SHA-256: {$actualChecksum}",
                ]),
                'performed_by' => $user->id,
            ]);

            return $request->fresh([
                'documentType',
                'resident',
                'requestedFor',
                'files',
                'signer',
                'logs.performedBy',
            ]);
        });

        $this->notifyDocumentReadyForRelease($request);

        // Anchor the finalized pickup document.
        $file = $request->files()
            ->latest('id')
            ->first();

        if ($file) {
            CreateDocumentBlockchainAnchor::dispatch($file->id);
        }

        return $request;
    }
    
}