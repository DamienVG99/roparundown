<?php

namespace App\Models;

use App\Enums\ItemStatus;
use App\Enums\ItemType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RundownItem extends Model
{
    use HasFactory;

    protected $attributes = ['status' => 'planned'];

    protected $fillable = [
        'rundown_hour_id', 'position', 'type', 'title', 'note', 'planned_duration_seconds', 'status',
        'started_at', 'ended_at', 'anchor_at', 'anchor_window_seconds',
        'fixed_item_id', 'caller_id', 'submission_id',
        'news_reader_id', 'reader_duration_seconds', 'reader_ready_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => ItemType::class,
            'status' => ItemStatus::class,
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'anchor_at' => 'datetime',
            'reader_ready_at' => 'datetime',
        ];
    }

    /** De lengte waarmee de tijdlijn rekent: wat de nieuwslezer opgeeft gaat voor. */
    public function effectiveDurationSeconds(): int
    {
        return $this->reader_duration_seconds ?? $this->planned_duration_seconds;
    }

    public function hour(): BelongsTo
    {
        return $this->belongsTo(RundownHour::class, 'rundown_hour_id');
    }

    public function fixedItem(): BelongsTo
    {
        return $this->belongsTo(FixedItem::class);
    }

    public function caller(): BelongsTo
    {
        return $this->belongsTo(Caller::class);
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function newsReader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'news_reader_id');
    }
}
