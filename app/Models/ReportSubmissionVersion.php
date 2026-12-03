<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportSubmissionVersion extends Model
{
    protected $fillable = [
        'report_submission_id',
        'version_number',
        'file_path',
        'file_filename',
        'uploaded_by',
    ];

    protected $casts = [
        'version_number' => 'integer',
    ];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(ReportSubmission::class, 'report_submission_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function reviews()
    {
        return $this->hasMany(
            ReportSubmissionReview::class,
            'report_submission_version_id'
        );
    }
}
