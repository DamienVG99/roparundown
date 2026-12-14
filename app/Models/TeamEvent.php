<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamEvent extends Model
{
    protected $table = 'team_events';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'is_highlight' => 'boolean'];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
