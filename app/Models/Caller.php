<?php

namespace App\Models;

use App\Enums\CallerStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Caller extends Model
{
    use HasFactory;

    protected $attributes = ['status' => 'waiting'];

    protected $fillable = ['reporter_id', 'line', 'location', 'topic', 'dj_note', 'status'];

    protected function casts(): array
    {
        return ['status' => CallerStatus::class];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function rundownItem(): HasOne
    {
        return $this->hasOne(RundownItem::class);
    }
}
