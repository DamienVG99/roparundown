<?php

namespace App\Models;

use App\Enums\ItemType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HourTemplateSlot extends Model
{
    use HasFactory;

    protected $fillable = ['hour_template_id', 'position', 'type', 'fixed_item_id', 'title', 'duration_seconds', 'anchor_minute'];

    protected function casts(): array
    {
        return ['type' => ItemType::class];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(HourTemplate::class, 'hour_template_id');
    }

    public function fixedItem(): BelongsTo
    {
        return $this->belongsTo(FixedItem::class);
    }
}
