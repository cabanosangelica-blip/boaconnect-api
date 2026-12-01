<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrivacyNotice extends Model
{
    protected $fillable = [
        'version',
        'title',
        'content',
        'effective_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'effective_at' => 'date',
            'is_active' => 'boolean',
        ];
    }
}
