<?php

namespace App\Services\Auth\DTOs;

use App\Enums\ResidentMatchResult;
use App\Models\Resident;
use App\Models\VerificationCode;

class ResidentMatchResponse extends AuthResponse
{
    public function __construct(
        bool $success,
        string $message,
        public readonly ResidentMatchResult $result,
        public readonly ?Resident $resident = null,
        public readonly ?VerificationCode $verification = null,
        public readonly ?string $reason = null,
    ) {
        parent::__construct($success, $message);
    }
}