<?php

namespace App\Livewire\Schermen;

use App\Enums\ItemStatus;
use App\Rundown\RundownQuery;
use App\Rundown\Timeline;
use App\Rundown\TimelineEntry;

/**
 * Gedeelde hulp voor de drie schermen: haal de tijdlijn op en pak er het nodige uit.
 * Schermen zijn alleen-lezen en halen de stand zelf op na een RundownUpdated-event.
 */
trait LoadsTimeline
{
    /** @return list<TimelineEntry> */
    protected function entries(): array
    {
        return RundownQuery::timeline(now());
    }

    /** @param list<TimelineEntry> $entries */
    protected function liveEntry(array $entries): ?TimelineEntry
    {
        foreach ($entries as $entry) {
            if ($entry->item->status === ItemStatus::Live) {
                return $entry;
            }
        }

        return null;
    }

    /**
     * Geplande items die nog moeten komen, in volgorde.
     *
     * @param  list<TimelineEntry>  $entries
     * @return list<TimelineEntry>
     */
    protected function upcoming(array $entries): array
    {
        return array_values(array_filter(
            $entries,
            fn (TimelineEntry $e) => $e->item->status === ItemStatus::Planned && $e->durationSeconds > 0,
        ));
    }
}
