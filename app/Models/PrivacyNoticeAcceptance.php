<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PrivacyNoticeAcceptance extends Model
{
    protected $fillable = [
        'acceptance_token',
        'privacy_notice_id',
        'recipient',
        'channel',
        'notice_version',
        'notice_content_hash',
        'accepted_at',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'accepted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (PrivacyNoticeAcceptance $acceptance) {
            $acceptance->acceptance_token ??= (string) Str::uuid();
        });
    }

    public function privacyNotice(): BelongsTo
    {
        return $this->belongsTo(PrivacyNotice::class);
    }
}
