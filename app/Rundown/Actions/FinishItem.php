<?php

namespace App\Rundown\Actions;

use App\Enums\CallerStatus;
use App\Enums\ItemStatus;
use App\Events\InboxUpdated;
use App\Events\RundownUpdated;
use App\Models\RundownItem;

/** Rondt het live item af. De werkelijke eindtijd wordt bewaard; de tijdlijn rekent daarmee verder. */
final class FinishItem
{
    public function __invoke(RundownItem $item): RundownItem
    {
        if ($item->status !== ItemStatus::Live) {
            return $item;
        }

        $item->update(['status' => ItemStatus::Done, 'ended_at' => now()]);
        $item->caller?->update(['status' => CallerStatus::Done]);

        RundownUpdated::dispatch('finished');
        InboxUpdated::dispatch();

        return $item;
    }
}
