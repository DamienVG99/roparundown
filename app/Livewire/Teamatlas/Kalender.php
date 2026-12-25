<?php

namespace App\Livewire\Teamatlas;

use App\Enums\Role;
use App\Models\TeamRoute;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Maandkalender met de events van alle teams (zelfde filters als de eventlijst). */
#[Layout('components.layouts.app')]
#[Title('Kalender')]
class Kalender extends Component
{
    /** Eerste dag van de getoonde maand, als Y-m-d. */
    public string $month = '';

    public string $routeId = '';

    public string $search = '';

    public bool $onlyHighlights = false;

    public function mount(): void
    {
        $this->month = now()->startOfMonth()->toDateString();
        $this->routeId = (string) session('teamatlas.route', '');
    }

    public function shift(int $months): void
    {
        $this->month = CarbonImmutable::parse($this->month)->addMonthsNoOverflow($months)->startOfMonth()->toDateString();
    }

    public function today(): void
    {
        $this->month = now()->startOfMonth()->toDateString();
    }

    public function render()
    {
        abort_unless(auth()->user()->hasRole(Role::Regie, Role::Redactie, Role::Eindredactie), 403);

        $first = CarbonImmutable::parse($this->month)->startOfMonth();
        // Het raster loopt van maandag voor de 1e tot zondag na de laatste dag.
        $start = $first->startOfWeek();
        $end = $first->endOfMonth()->endOfWeek();

        $events = Events::query('', $this->routeId, $this->search, $this->onlyHighlights)
            ->whereBetween('starts_at', [$start, $end])
            ->get()
            ->groupBy(fn ($e) => $e->starts_at->toDateString());

        $weeks = [];
        for ($day = $start; $day <= $end; $day = $day->addDay()) {
            $weeks[(int) floor($day->diffInDays($start) / 7)][] = $day;
        }

        return view('livewire.teamatlas.kalender', [
            'first' => $first,
            'weeks' => $weeks,
            'events' => $events,
            'count' => $events->flatten(1)->filter(fn ($e) => $e->starts_at->isSameMonth($first))->count(),
            'routes' => TeamRoute::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }
}
