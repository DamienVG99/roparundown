<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamResult extends Model
{
    protected $table = 'team_results';

    protected $guarded = [];

    protected function casts(): array
    {
        return [];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
