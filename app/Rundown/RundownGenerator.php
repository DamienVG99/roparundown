<?php

namespace App\Rundown;

use App\Enums\ItemType;
use App\Models\HourTemplate;
use App\Models\RundownHour;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;

/**
 * Rolt uren van de rundown uit een uursjabloon uit (standaard: het standaardsjabloon).
 * Een uur dat al bestaat wordt nooit overschreven, dus dit kan veilig vaak draaien.
 */
final class RundownGenerator
{
    /** Hoeveel seconden het nieuws voor of na zijn richttijd mag vallen. */
    public const NEWS_WINDOW_SECONDS = 180;

    /**
     * Maak één uur aan. Geeft null terug als het uur al bestond of er geen sjabloon is.
     */
    public function generateHour(DateTimeInterface $hourStart, ?HourTemplate $template = null): ?RundownHour
    {
        $start = CarbonImmutable::instance($hourStart)->startOfHour();
        $template ??= HourTemplate::query()->where('is_default', true)->first();

        if ($template === null || RundownHour::query()->where('starts_at', $start)->exists()) {
            return null;
        }

        return DB::transaction(function () use ($start, $template) {
            $hour = RundownHour::create(['starts_at' => $start, 'hour_template_id' => $template->id]);

            foreach ($template->slots()->with('fixedItem')->get() as $position => $slot) {
                $anchorMinute = $slot->anchor_minute ?? match ($slot->type) {
                    ItemType::NewsNos => 0,
                    ItemType::NewsRr => 30,
                    default => null,
                };
                $isNews = $slot->type->isNews();

                $hour->items()->create([
                    'position' => $position,
                    'type' => $slot->type,
                    'title' => $slot->title ?? $slot->fixedItem?->name ?? $slot->type->label(),
                    'planned_duration_seconds' => $slot->duration_seconds,
                    'fixed_item_id' => $slot->fixed_item_id,
                    'anchor_at' => $isNews && $anchorMinute !== null ? $start->addMinutes($anchorMinute) : null,
                    'anchor_window_seconds' => $isNews && $anchorMinute !== null ? self::NEWS_WINDOW_SECONDS : null,
                ]);
            }

            return $hour;
        });
    }

    /**
     * Zorg dat het huidige uur en de komende uren bestaan.
     *
     * @return int aantal nieuw aangemaakte uren
     */
    public function generateAhead(DateTimeInterface $now, int $hoursAhead = 6): int
    {
        $start = CarbonImmutable::instance($now)->startOfHour();
        $created = 0;

        for ($i = 0; $i <= $hoursAhead; $i++) {
            if ($this->generateHour($start->addHours($i)) !== null) {
                $created++;
            }
        }

        return $created;
    }

    /**
     * Zet alle uren van de uitzendperiode in één keer klaar: van het uur waarin $start valt
     * tot het moment $end (een uur dat om $end begint hoort er niet meer bij).
     * Bestaande uren blijven ongemoeid, dus dit kan veilig opnieuw draaien.
     *
     * @return int aantal nieuw aangemaakte uren
     */
    public function generatePeriod(DateTimeInterface $start, DateTimeInterface $end): int
    {
        $hour = CarbonImmutable::instance($start)->startOfHour();
        $end = CarbonImmutable::instance($end);
        $created = 0;

        while ($hour < $end) {
            if ($this->generateHour($hour) !== null) {
                $created++;
            }
            $hour = $hour->addHour();
        }

        return $created;
    }
}
