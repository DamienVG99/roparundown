<?php

namespace App\Livewire\Teamatlas;

use App\Enums\Role;
use App\Models\TeamEvent;
use App\Models\TeamRoute;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Lijst van alle events van alle teams, op datum, met filters, CSV-export en printweergave. */
#[Layout('components.layouts.app')]
#[Title('Events')]
class Events extends Component
{
    public string $year = '';

    public string $routeId = '';

    public string $search = '';

    public bool $onlyHighlights = false;

    public function mount(): void
    {
        $this->year = (string) now()->year;
        $this->routeId = (string) session('teamatlas.route', '');
    }

    /** Dezelfde query voor het scherm en de export. */
    public static function query(string $year, string $routeId, string $search, bool $onlyHighlights): Builder
    {
        return TeamEvent::query()
            ->with('team.route')
            ->when($year !== '', fn ($q) => $q->whereYear('starts_at', $year))
            ->when($routeId !== '', fn ($q) => $q->whereHas('team', fn ($q) => $q->where('team_route_id', $routeId)))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('title', 'like', "%{$search}%")
                ->orWhere('location', 'like', "%{$search}%")
                ->orWhereHas('team', fn ($q) => $q->where('name', 'like', "%{$search}%"))))
            ->when($onlyHighlights, fn ($q) => $q->where('is_highlight', true))
            ->orderBy('starts_at');
    }

    public function render()
    {
        abort_unless(auth()->user()->hasRole(Role::Regie, Role::Redactie, Role::Eindredactie), 403);

        return view('livewire.teamatlas.events', [
            'events' => self::query($this->year, $this->routeId, $this->search, $this->onlyHighlights)->get(),
            'routes' => TeamRoute::orderBy('sort_order')->orderBy('name')->get(),
            'years' => TeamEvent::query()->pluck('starts_at')->map->year->push((int) now()->year)->unique()->sortDesc()->values(),
            'exportUrl' => route('teams.events.export', array_filter([
                'year' => $this->year, 'route' => $this->routeId, 'q' => $this->search, 'highlights' => $this->onlyHighlights ? 1 : null,
            ])),
        ]);
    }
}
