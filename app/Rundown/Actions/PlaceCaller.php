<?php

namespace App\Rundown\Actions;

use App\Enums\CallerStatus;
use App\Enums\ItemType;
use App\Events\InboxUpdated;
use App\Models\Caller;
use App\Models\RundownItem;

/** Zet een inbeller in een vrij blok via de gedeelde PlaceInFlexBlock. */
final class PlaceCaller
{
    public const DEFAULT_SECONDS = 180;

    public function __invoke(Caller $caller, RundownItem $flex, int $seconds = self::DEFAULT_SECONDS): RundownItem
    {
        $caller->loadMissing('reporter');

        $title = collect([$caller->reporter?->name, $caller->topic ?: $caller->location])->filter()->implode(' · ') ?: 'Inbeller';

        $item = (new PlaceInFlexBlock)($flex, [
            'type' => ItemType::Caller,
            'title' => $title,
            'note' => $caller->dj_note,
            'planned_duration_seconds' => $seconds,
            'caller_id' => $caller->id,
        ]);

        $caller->update(['status' => CallerStatus::Scheduled]);
        InboxUpdated::dispatch();

        return $item;
    }
}
