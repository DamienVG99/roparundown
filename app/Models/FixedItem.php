<?php

namespace App\Models;

use App\Enums\ItemType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FixedItem extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'type', 'default_duration_seconds', 'description', 'active'];

    protected function casts(): array
    {
        return ['type' => ItemType::class, 'active' => 'boolean'];
    }
}
