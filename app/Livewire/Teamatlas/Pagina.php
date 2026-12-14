<?php

namespace App\Livewire\Teamatlas;

use App\Enums\Role;
use App\Models\Team;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Team')]
class Pagina extends Component
{
    public Team $team;

    public int $year;

    public function mount(Team $team): void
    {
        $user = auth()->user();

        // Een verslaggever mag alleen teams van zijn eigen route zien.
        if ($user->hasRole(Role::Verslaggever)) {
            abort_unless($user->team_route_id && $user->team_route_id === $team->team_route_id, 403);
        }

        $this->team = $team;
        $this->year = (int) now()->year;
    }

    public function render()
    {
        $user = auth()->user();
        $isReporter = $user->hasRole(Role::Verslaggever);

        $events = $this->team->events()->whereYear('starts_at', $this->year)->get();

        $years = $this->team->events()->pluck('starts_at')->map->year
            ->merge($this->team->results()->pluck('year'))
            ->push((int) now()->year)
            ->unique()->sortDesc()->values();

        return view('livewire.teamatlas.pagina', [
            'events' => $events,
            'highlight' => $events->firstWhere('is_highlight', true),
            'years' => $years,
            'results' => $this->team->results,
            'passages' => $this->team->passages,
            'handovers' => $this->team->chequeHandovers,
            'stories' => $isReporter ? collect() : $this->team->stories,
            'history' => $isReporter ? collect() : $this->team->historyEntries,
            'isReporter' => $isReporter,
            'canEdit' => $user->hasRole(Role::Redactie, Role::Eindredactie),
        ]);
    }
}
