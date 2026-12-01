<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DocumentLogo\StoreDocumentLogoRequest;
use App\Http\Requests\DocumentLogo\UpdateDocumentLogoRequest;
use App\Http\Resources\DocumentLogoResource;
use App\Services\DocumentLogo\DocumentLogoFileService;
use App\Services\DocumentLogo\DocumentLogoService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class DocumentLogoController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected DocumentLogoService $service,
        protected DocumentLogoFileService $fileService,
    ) {}

    public function index(Request $request)
    {
        $paginator = $this->service->paginate(
            $request->user(),
            $request->only([
                'search',
                'position',
                'is_active',
            ]),
            max(1, min($request->integer('per_page', 15), 100)),
        );

        return $this->paginated(
            $paginator,
            DocumentLogoResource::collection($paginator),
            'Document logos retrieved successfully.'
        );
    }

    public function store(StoreDocumentLogoRequest $request)
    {
        $logo = $this->service->store(
            $request->user(),
            $request->validated(),
        );

        return $this->success(
            new DocumentLogoResource($logo),
            'Document logo uploaded successfully.'
        );
    }

    public function show(int $documentLogo)
    {
        $logo = $this->service->findForAdmin(
            request()->user(),
            $documentLogo,
        );

        return $this->success(
            new DocumentLogoResource($logo),
            'Document logo retrieved successfully.'
        );
    }

    public function update(
        UpdateDocumentLogoRequest $request,
        int $documentLogo,
    ) {
        $logo = $this->service->update(
            $request->user(),
            $documentLogo,
            $request->validated(),
        );

        return $this->success(
            new DocumentLogoResource($logo),
            'Document logo updated successfully.'
        );
    }

    public function activate(int $documentLogo)
    {
        $logo = $this->service->activate(
            request()->user(),
            $documentLogo,
        );

        return $this->success(
            new DocumentLogoResource($logo),
            'Document logo activated successfully.'
        );
    }

    public function deactivate(int $documentLogo)
    {
        $logo = $this->service->deactivate(
            request()->user(),
            $documentLogo,
        );

        return $this->success(
            new DocumentLogoResource($logo),
            'Document logo deactivated successfully.'
        );
    }

    public function destroy(int $documentLogo)
    {
        $this->service->destroy(
            request()->user(),
            $documentLogo,
        );

        return $this->success(
            null,
            'Document logo deleted successfully.'
        );
    }

    public function image(int $documentLogo)
    {
        $logo = $this->service->findForAdmin(
            request()->user(),
            $documentLogo,
        );

        return $this->fileService->response($logo);
    }
}
