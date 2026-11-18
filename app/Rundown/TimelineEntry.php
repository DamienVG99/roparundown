<?php

namespace App\Rundown;

use App\Models\RundownItem;
use Carbon\CarbonImmutable;

/**
 * De berekende plek van één item op de tijdlijn.
 */
final class TimelineEntry
{
    public function __construct(
        public readonly RundownItem $item,
        public readonly CarbonImmutable $expectedStart,
        public readonly CarbonImmutable $expectedEnd,
        /** Duur na krimpen of rekken van vrije blokken. */
        public readonly int $durationSeconds,
        /**
         * Alleen voor ankers (nieuws): hoeveel seconden er nog kan uitlopen voordat
         * het nieuws buiten zijn venster valt. Negatief = valt er al buiten.
         */
        public readonly ?int $slackSeconds = null,
    ) {}

    public function isAnchor(): bool
    {
        return $this->item->anchor_at !== null;
    }

    /** Seconden te laat (+) of te vroeg (-) ten opzichte van de richttijd van het anker. */
    public function anchorDeviationSeconds(): ?int
    {
        if (! $this->isAnchor()) {
            return null;
        }

        return (int) CarbonImmutable::instance($this->item->anchor_at)->diffInSeconds($this->expectedStart, false);
    }

    public function withinAnchorWindow(): ?bool
    {
        $deviation = $this->anchorDeviationSeconds();

        return $deviation === null ? null : abs($deviation) <= ($this->item->anchor_window_seconds ?? 0);
    }
}
