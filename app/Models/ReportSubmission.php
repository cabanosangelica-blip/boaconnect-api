<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class ReportSubmission extends Model implements AuditableContract
{
    use SoftDeletes, Auditable;

    protected $fillable = [
        'barangay_id',
        'report_type_id',
        'title',
        'reporting_period',
        'remarks',
        'status',
        'submitted_by',
    ];

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function reportType(): BelongsTo
    {
        return $this->belongsTo(ReportType::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ReportSubmissionVersion::class);
    }

    public function latestVersion()
    {
        return $this->hasOne(ReportSubmissionVersion::class)
            ->ofMany('version_number', 'max');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ReportSubmissionReview::class);
    }
}
