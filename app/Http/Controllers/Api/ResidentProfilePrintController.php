<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Resident;
use App\Services\InhabitantProfileGenerationService;
use App\Services\ResidentService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ResidentProfilePrintController extends Controller
{
    public function __construct(
        protected ResidentService $residentService,
        protected InhabitantProfileGenerationService $generationService
    ) {}

    public function __invoke(Resident $resident): Response
    {
        $resident = $this->residentService
            ->findForProfilePrint($resident);

        $pdf = $this->generationService->generate($resident);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf(
                'inline; filename="inhabitant-profile-%s.pdf"',
                $resident->id
            ),
        ]);
    }
}
