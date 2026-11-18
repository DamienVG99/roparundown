<?php

namespace App\Rundown\Actions;

use App\Enums\ItemStatus;
use App\Events\RundownUpdated;
use App\Models\RundownItem;
use Illuminate\Support\Facades\DB;

/**
 * Verplaatst een gepland item in dit of een ander uur, vóór een ander item (of achteraan als $beforeId null is).
 * Nieuws is een anker en blijft staan; items die al live of klaar zijn ook.
 */
final class MoveItem
{
    public function __invoke(RundownItem $item, int $hourId, ?int $beforeId = null): bool
    {
        if ($item->status !== ItemStatus::Planned || $item->anchor_at !== null) {
            return false;
        }

        DB::transaction(function () use ($item, $hourId, $beforeId) {
            $oldHourId = $item->rundown_hour_id;

            $others = RundownItem::where('rundown_hour_id', $hourId)
                ->where('id', '!=', $item->id)
                ->orderBy('position')
                ->pluck('id')
                ->all();

            $at = $beforeId === null ? false : array_search($beforeId, $others, true);
            array_splice($others, $at === false ? count($others) : $at, 0, [$item->id]);
            $this->renumber($hourId, $others, $item);

            if ($oldHourId !== $hourId) {
                $this->renumber($oldHourId, RundownItem::where('rundown_hour_id', $oldHourId)->orderBy('position')->pluck('id')->all());
            }
        });

        RundownUpdated::dispatch('moved');

        return true;
    }

    /** @param list<int> $ids */
    private function renumber(int $hourId, array $ids, ?RundownItem $moved = null): void
    {
        foreach ($ids as $position => $id) {
            RundownItem::whereKey($id)->update(
                ['position' => $position] + ($moved && $moved->id === $id ? ['rundown_hour_id' => $hourId] : [])
            );
        }
    }
}
