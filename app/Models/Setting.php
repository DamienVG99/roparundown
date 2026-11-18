<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public static function get(string $key): ?string
    {
        return static::query()->whereKey($key)->value('value');
    }

    public static function put(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /**
     * De uitzendperiode (begin en einde), of null als die nog niet is ingesteld.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}|null
     */
    public static function broadcastPeriod(): ?array
    {
        $start = static::get('broadcast_start');
        $end = static::get('broadcast_end');

        if (! $start || ! $end) {
            return null;
        }

        return [CarbonImmutable::parse($start), CarbonImmutable::parse($end)];
    }
}
