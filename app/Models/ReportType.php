<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class ReportType extends Model implements AuditableContract
{
    use SoftDeletes, Auditable;

    protected $fillable = ['report_type', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function submissions()
    {
        return $this->hasMany(ReportSubmission::class, 'report_type_id');
    }
}
