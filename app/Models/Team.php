<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Team extends Model
{
    protected $guarded = [];

    public function route(): BelongsTo
    {
        return $this->belongsTo(TeamRoute::class, 'team_route_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(TeamEvent::class)->orderBy('starts_at');
    }

    public function results(): HasMany
    {
        return $this->hasMany(TeamResult::class)->orderBy('year');
    }

    public function passages(): HasMany
    {
        return $this->hasMany(TeamPassage::class)->orderBy('expected_at');
    }

    public function chequeHandovers(): HasMany
    {
        return $this->hasMany(TeamChequeHandover::class)->orderBy('scheduled_at');
    }

    public function stories(): HasMany
    {
        return $this->hasMany(TeamStory::class)->orderBy('sort_order')->orderBy('id');
    }

    public function historyEntries(): HasMany
    {
        return $this->hasMany(TeamHistoryEntry::class)->orderBy('year');
    }

    /** Totaal over alle jaren, in centen. */
    public function totalRaisedCents(): int
    {
        return (int) $this->results()->sum('amount_cents');
    }
}
