<?php

namespace App\Rundown;

use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Models\RundownItem;
use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Rekent uit wanneer elk item in de rundown verwacht wordt.
 *
 * Uitgangspunten (afgesproken met de eindredactie):
 * - Items hebben een richttijd en mogen uitlopen; een goed interview kap je niet af.
 * - Alleen nieuws is een anker, en dat is semi-vast: een paar minuten ervoor of erna mag.
 * - Loopt iets uit, dan krimpen eerst de vrije blokken vóór het volgende anker.
 * - Is er tijd over, dan rekt het laatste vrije blok vóór het anker op (muziek vult).
 *
 * De klasse is puur rekenwerk: geen database, geen klok. Dat maakt hem makkelijk te testen.
 */
final class Timeline
{
    /**
     * @param  iterable<RundownItem>  $items  Items in uitzendvolgorde (over uren heen).
     * @param  DateTimeInterface  $now  Huidige tijd.
     * @param  DateTimeInterface|null  $startAt  Begin als er nog niets gestart is (standaard: nu).
     * @return list<TimelineEntry>
     */
    public static function compute(iterable $items, DateTimeInterface $now, ?DateTimeInterface $startAt = null): array
    {
        $now = CarbonImmutable::instance($now);
        $cursor = CarbonImmutable::instance($startAt ?? $now);

        $items = array_values(array_filter(
            is_array($items) ? $items : iterator_to_array($items, false),
            fn (RundownItem $item) => $item->status !== ItemStatus::Skipped,
        ));

        $entries = [];
        $pending = []; // geplande items die wachten tot we het volgende anker kennen

        foreach ($items as $item) {
            if ($item->status === ItemStatus::Done) {
                $start = CarbonImmutable::instance($item->started_at ?? $cursor);
                $end = CarbonImmutable::instance($item->ended_at ?? $start->addSeconds($item->effectiveDurationSeconds()));
                $entries[] = new TimelineEntry($item, $start, $end, (int) $start->diffInSeconds($end));
                $cursor = $end;

                continue;
            }

            if ($item->status === ItemStatus::Live) {
                $start = CarbonImmutable::instance($item->started_at ?? $now);
                $plannedEnd = $start->addSeconds($item->effectiveDurationSeconds());
                $end = $plannedEnd->greaterThan($now) ? $plannedEnd : $now; // uitlopen mag
                $entries[] = new TimelineEntry($item, $start, $end, (int) $start->diffInSeconds($end));
                $cursor = $end;

                continue;
            }

            // Gepland item.
            if ($item->anchor_at === null) {
                $pending[] = $item;

                continue;
            }

            [$segment, $cursor] = self::placeSegment($pending, $item, $cursor);
            array_push($entries, ...$segment);
            $pending = [];
        }

        // Items na het laatste anker: gewoon achter elkaar.
        foreach ($pending as $item) {
            $duration = $item->effectiveDurationSeconds();
            $entries[] = new TimelineEntry($item, $cursor, $cursor->addSeconds($duration), $duration);
            $cursor = $cursor->addSeconds($duration);
        }

        return $entries;
    }

    /**
     * Zet de items vóór een anker neer en daarna het anker zelf.
     *
     * @param  list<RundownItem>  $before
     * @return array{0: list<TimelineEntry>, 1: CarbonImmutable}
     */
    private static function placeSegment(array $before, RundownItem $anchor, CarbonImmutable $cursor): array
    {
        $anchorAt = CarbonImmutable::instance($anchor->anchor_at);
        $window = $anchor->anchor_window_seconds ?? 0;

        $durations = array_map(fn (RundownItem $i) => $i->effectiveDurationSeconds(), $before);
        $arrival = $cursor->addSeconds(array_sum($durations));
        $difference = (int) $anchorAt->diffInSeconds($arrival, false); // + = te laat, - = te vroeg

        $flexIndexes = array_keys(array_filter($before, fn (RundownItem $i) => $i->type === ItemType::Flex));

        if ($difference > 0) {
            // Te laat: krimp vrije blokken, het laatste eerst.
            foreach (array_reverse($flexIndexes) as $index) {
                $cut = min($durations[$index], $difference);
                $durations[$index] -= $cut;
                $difference -= $cut;
                if ($difference === 0) {
                    break;
                }
            }
        } elseif ($difference < 0 && $flexIndexes !== []) {
            // Te vroeg: het laatste vrije blok rekt op tot de richttijd.
            $durations[end($flexIndexes)] += -$difference;
        }

        $minimalArrival = $cursor->addSeconds(array_sum(array_map(
            fn (RundownItem $i, int $index) => in_array($index, $flexIndexes, true) ? 0 : $durations[$index],
            $before,
            array_keys($before),
        )));

        $entries = [];
        foreach ($before as $index => $item) {
            $entries[] = new TimelineEntry($item, $cursor, $cursor->addSeconds($durations[$index]), $durations[$index]);
            $cursor = $cursor->addSeconds($durations[$index]);
        }

        // Kwam alles te vroeg uit en is er geen vrij blok, dan wacht het nieuws op zijn richttijd.
        $anchorStart = $cursor->lessThan($anchorAt) ? $anchorAt : $cursor;
        $duration = $anchor->effectiveDurationSeconds();
        $slack = (int) $minimalArrival->diffInSeconds($anchorAt->addSeconds($window), false);

        $entries[] = new TimelineEntry($anchor, $anchorStart, $anchorStart->addSeconds($duration), $duration, $slack);

        return [$entries, $anchorStart->addSeconds($duration)];
    }

    /**
     * Het eerstvolgende anker (nieuws) dat nog niet begonnen is.
     *
     * @param  list<TimelineEntry>  $entries
     */
    public static function nextAnchor(array $entries): ?TimelineEntry
    {
        foreach ($entries as $entry) {
            if ($entry->isAnchor() && $entry->item->status === ItemStatus::Planned) {
                return $entry;
            }
        }

        return null;
    }
}
