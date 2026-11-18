<?php

namespace App\Rundown\Actions;

use App\Enums\CallerStatus;
use App\Enums\ItemStatus;
use App\Events\InboxUpdated;
use App\Events\RundownUpdated;
use App\Models\RundownItem;

/** Slaat een gepland item over. Een inbeller gaat dan terug naar "aan de lijn". */
final class SkipItem
{
    public function __invoke(RundownItem $item): RundownItem
    {
        if ($item->status !== ItemStatus::Planned) {
            return $item;
        }

        $item->update(['status' => ItemStatus::Skipped]);
        $item->caller?->update(['status' => CallerStatus::Waiting]);

        RundownUpdated::dispatch('skipped');
        InboxUpdated::dispatch();

        return $item;
    }
}
