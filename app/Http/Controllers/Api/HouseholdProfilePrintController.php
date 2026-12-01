<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Household;
use App\Services\HouseholdProfileGenerationService;
use App\Services\HouseholdService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class HouseholdProfilePrintController extends Controller
{
    public function __construct(
        protected HouseholdService $householdService,
        protected HouseholdProfileGenerationService $generationService
    ) {}

    public function __invoke(Household $household): Response
    {
        $household = $this->householdService
            ->findForProfilePrint($household);

        $pdf = $this->generationService->generate($household);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => sprintf(
                'inline; filename="household-profile-%s.pdf"',
                $household->household_no
            ),
        ]);
    }
}
