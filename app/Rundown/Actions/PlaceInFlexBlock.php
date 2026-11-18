<?php

namespace App\Rundown\Actions;

use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Events\RundownUpdated;
use App\Models\RundownItem;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Zet een nieuw item (inbeller of ingestuurd item) in een vrij blok.
 * Het nieuwe item komt vóór het vrije blok; het vrije blok krimpt met de lengte ervan.
 *
 * Gedeeld door de regie (inbellers) en de inbox (ingestuurde items).
 */
final class PlaceInFlexBlock
{
    /** @param  array<string, mixed>  $attributes  type, title, planned_duration_seconds, note, caller_id/submission_id */
    public function __invoke(RundownItem $flex, array $attributes): RundownItem
    {
        if ($flex->type !== ItemType::Flex || $flex->status !== ItemStatus::Planned) {
            throw new InvalidArgumentException('Alleen een gepland vrij blok kan gevuld worden.');
        }

        $item = DB::transaction(function () use ($flex, $attributes) {
            RundownItem::where('rundown_hour_id', $flex->rundown_hour_id)
                ->where('position', '>=', $flex->position)
                ->increment('position');

            $item = RundownItem::create(array_merge($attributes, [
                'rundown_hour_id' => $flex->rundown_hour_id,
                'position' => $flex->position,
                'status' => ItemStatus::Planned,
            ]));

            $flex->refresh();
            $flex->update([
                'planned_duration_seconds' => max(0, $flex->planned_duration_seconds - $item->planned_duration_seconds),
            ]);

            return $item;
        });

        RundownUpdated::dispatch('placed');

        return $item;
    }
}
