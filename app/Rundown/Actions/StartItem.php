<?php

namespace App\Rundown\Actions;

use App\Enums\CallerStatus;
use App\Enums\ItemStatus;
use App\Events\InboxUpdated;
use App\Events\RundownUpdated;
use App\Models\RundownItem;
use Illuminate\Support\Facades\DB;

/**
 * Zet een item live. Het item dat nu live was wordt afgerond: er is maar één item tegelijk "nu".
 */
final class StartItem
{
    public function __invoke(RundownItem $item): RundownItem
    {
        if ($item->status !== ItemStatus::Planned) {
            return $item;
        }

        DB::transaction(function () use ($item) {
            RundownItem::where('status', ItemStatus::Live->value)->get()->each(function (RundownItem $live) {
                $live->update(['status' => ItemStatus::Done, 'ended_at' => now()]);
                $live->caller?->update(['status' => CallerStatus::Done]);
            });

            $item->update(['status' => ItemStatus::Live, 'started_at' => now(), 'ended_at' => null]);
            $item->caller?->update(['status' => CallerStatus::OnAir]);
        });

        RundownUpdated::dispatch('started');
        InboxUpdated::dispatch();

        return $item;
    }
}
