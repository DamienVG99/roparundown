<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RundownHour extends Model
{
    use HasFactory;

    protected $fillable = ['starts_at', 'hour_template_id'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(RundownItem::class)->orderBy('position');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(HourTemplate::class, 'hour_template_id');
    }
}
