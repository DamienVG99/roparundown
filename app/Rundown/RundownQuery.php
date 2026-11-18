<?php

namespace App\Rundown;

use App\Models\RundownItem;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Collection;

/**
 * Haalt de items op rond een moment, in uitzendvolgorde, klaar voor Timeline::compute().
 * Alle schermen gebruiken dit, zodat iedereen dezelfde stand ziet.
 */
final class RundownQuery
{
    /** @return Collection<int, RundownItem> */
    public static function around(DateTimeInterface $now, int $hoursBefore = 1, int $hoursAfter = 3): Collection
    {
        $now = CarbonImmutable::instance($now);
        $from = $now->startOfHour()->subHours($hoursBefore);
        $until = $now->startOfHour()->addHours($hoursAfter);

        return RundownItem::query()
            ->select('rundown_items.*')
            ->join('rundown_hours', 'rundown_hours.id', '=', 'rundown_items.rundown_hour_id')
            ->whereBetween('rundown_hours.starts_at', [$from, $until])
            ->orderBy('rundown_hours.starts_at')
            ->orderBy('rundown_items.position')
            ->with(['hour', 'caller.reporter', 'submission', 'newsReader'])
            ->get();
    }

    /** @return list<TimelineEntry> */
    public static function timeline(DateTimeInterface $now, int $hoursBefore = 1, int $hoursAfter = 3): array
    {
        $items = self::around($now, $hoursBefore, $hoursAfter);
        $firstHour = $items->first()?->hour?->starts_at;

        return Timeline::compute($items, $now, $firstHour);
    }
}
