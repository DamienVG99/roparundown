<?php

namespace App\Rundown\Actions;

use App\Events\RundownUpdated;
use App\Models\RundownItem;

/** Pas titel, duur of de notitie voor de DJ aan. Bij een inbeller gaat de notitie ook naar de inbeller. */
final class UpdateItem
{
    /** @param  array{title?: string, planned_duration_seconds?: int, note?: ?string}  $changes */
    public function __invoke(RundownItem $item, array $changes): RundownItem
    {
        $item->update($changes);

        if (array_key_exists('note', $changes)) {
            $item->caller?->update(['dj_note' => $changes['note']]);
        }

        RundownUpdated::dispatch('edited');

        return $item;
    }

    /** "3:30" of "3.5" of "210" (seconden alleen met een dubbele punt) naar seconden. */
    public static function parseDuration(string $input): ?int
    {
        $input = trim(str_replace(',', '.', $input));

        if (preg_match('/^(\d{1,3}):([0-5]?\d)$/', $input, $m)) {
            return (int) $m[1] * 60 + (int) $m[2];
        }

        if (is_numeric($input) && (float) $input >= 0 && (float) $input <= 600) {
            return (int) round((float) $input * 60); // los getal = minuten
        }

        return null;
    }
}
