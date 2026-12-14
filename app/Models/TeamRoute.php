<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Een Roparun-route. Elk team rijdt één route en elke verslaggever doet één route. */
class TeamRoute extends Model
{
    protected $guarded = [];

    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    public function reporters(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
