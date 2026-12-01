<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use OwenIt\Auditing\Auditable;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class Announcement extends Model implements AuditableContract
{
    use HasFactory, SoftDeletes, Auditable;

    protected $fillable = [
        'barangay_id',
        'title',
        'content',
        'image_path',
        'image_filename',
        'attachment_path',
        'attachment_filename',
        'status',
        'published_at',
        'created_by',
        'published_by',
    ];

    protected $casts = [
        'published_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::forceDeleted(function (Announcement $announcement) {
            $disk = Storage::disk(config('filesystems.document_disk'));

            $paths = [
                $announcement->image_path,
                $announcement->attachment_path,
            ];

            foreach (array_filter($paths) as $path) {
                $disk->delete($path);
            }
        });
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
