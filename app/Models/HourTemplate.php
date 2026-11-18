<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HourTemplate extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'description', 'is_default'];

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }

    public function slots(): HasMany
    {
        return $this->hasMany(HourTemplateSlot::class)->orderBy('position');
    }
}
