<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ResidentContactUpdateRequest extends Model
{
    protected $fillable = [
        'resident_id',
        'contact_type',
        'current_contact',
        'requested_contact',
        'registration_verification_code_id',
        'contact_verification_code_id',
        'status',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function resident(): BelongsTo
    {
        return $this->belongsTo(Resident::class);
    }

    public function registrationVerificationCode(): BelongsTo
    {
        return $this->belongsTo(
            VerificationCode::class,
            'registration_verification_code_id'
        );
    }

    public function contactVerificationCode(): BelongsTo
    {
        return $this->belongsTo(
            VerificationCode::class,
            'contact_verification_code_id'
        );
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
