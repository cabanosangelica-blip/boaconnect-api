<?php

namespace App\Services;

use App\Models\Resident;
use Barryvdh\DomPDF\Facade\Pdf;

class InhabitantProfileGenerationService
{
    public function generate(Resident $resident): string
    {
        return Pdf::loadView('households.inhabitant-profile', [
            'resident' => $resident,
        ])
            ->setPaper('a4', 'portrait')
            ->output();
    }
}
