<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportSubmissionReview extends Model
{
    protected $fillable = [
        'report_submission_id',
        'report_submission_version_id',
        'reviewed_by',
        'action',
        'remarks',
    ];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(ReportSubmission::class, 'report_submission_id');
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(
            ReportSubmissionVersion::class,
            'report_submission_version_id'
        );
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
