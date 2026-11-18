<?php

namespace App\Models;

use App\Enums\UploadStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionFile extends Model
{
    use HasFactory;

    protected $attributes = ['upload_status' => 'pending', 'disk' => 'local', 'size_bytes' => 0, 'received_bytes' => 0];

    protected $fillable = [
        'submission_id', 'upload_key', 'original_name', 'mime_type', 'size_bytes', 'received_bytes',
        'disk', 'path', 'duration_seconds', 'upload_status',
    ];

    protected function casts(): array
    {
        return ['upload_status' => UploadStatus::class];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }
}
