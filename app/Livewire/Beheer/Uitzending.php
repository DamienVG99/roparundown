<?php

namespace App\Livewire\Beheer;

use App\Events\RundownUpdated;
use App\Models\HourTemplate;
use App\Models\RundownHour;
use App\Models\Setting;
use App\Rundown\RundownGenerator;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Uitzending')]
class Uitzending extends Component
{
    public string $start = '';

    public string $end = '';

    public ?string $result = null;

    public function mount(): void
    {
        $period = Setting::broadcastPeriod();
        if ($period) {
            $this->start = $period[0]->format('Y-m-d\TH:i');
            $this->end = $period[1]->format('Y-m-d\TH:i');
        }
    }

    public function save(): void
    {
        $this->validate([
            'start' => ['required', 'date'],
            'end' => ['required', 'date', 'after:start'],
        ], [], ['start' => 'begin', 'end' => 'einde']);

        Setting::put('broadcast_start', CarbonImmutable::parse($this->start)->toDateTimeString());
        Setting::put('broadcast_end', CarbonImmutable::parse($this->end)->toDateTimeString());
        $this->result = 'Uitzendperiode opgeslagen.';
    }

    /** Alle uren van de periode klaarzetten; bestaande uren blijven zoals ze zijn. */
    public function generate(RundownGenerator $generator): void
    {
        $this->save();

        if (! HourTemplate::query()->where('is_default', true)->exists()) {
            $this->result = 'Er is geen standaardsjabloon: stel er eerst een in bij Uursjablonen.';

            return;
        }

        $created = $generator->generatePeriod(CarbonImmutable::parse($this->start), CarbonImmutable::parse($this->end));
        if ($created > 0) {
            RundownUpdated::dispatch('uitzending klaargezet');
        }
        $this->result = $created > 0
            ? "{$created} uur/uren klaargezet."
            : 'Alle uren stonden al klaar, er is niets aangepast.';
    }

    /** Snel uren erbij: $count uren, aansluitend op het laatste uur dat al klaarstaat (of vanaf het huidige uur). */
    public function addHours(int $count, RundownGenerator $generator): void
    {
        $count = max(1, min($count, 48));

        if (! HourTemplate::query()->where('is_default', true)->exists()) {
            $this->result = 'Er is geen standaardsjabloon: stel er eerst een in bij Uursjablonen.';

            return;
        }

        $current = CarbonImmutable::now()->startOfHour();
        $last = RundownHour::query()->max('starts_at');
        $from = $last ? CarbonImmutable::parse($last)->addHour() : $current;
        if ($from < $current) {
            $from = $current;
        }

        $generator->generatePeriod($from, $from->addHours($count));
        RundownUpdated::dispatch('uren toegevoegd');
        $this->result = $count === 1
            ? 'Uur van '.$from->format('H:i').' toegevoegd.'
            : "{$count} uren toegevoegd, van {$from->format('H:i')} tot {$from->addHours($count)->format('H:i')}.";
    }

    public function render()
    {
        $hours = 0;
        if ($this->start !== '' && $this->end !== '' && strtotime($this->end) > strtotime($this->start)) {
            $hours = (int) ceil(
                (CarbonImmutable::parse($this->end)->getTimestamp() - CarbonImmutable::parse($this->start)->startOfHour()->getTimestamp()) / 3600
            );
        }

        return view('livewire.beheer.uitzending', ['hours' => $hours]);
    }
}
