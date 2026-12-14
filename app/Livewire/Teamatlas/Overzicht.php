<?php

namespace App\Livewire\Teamatlas;

use App\Enums\Role;
use App\Models\Team;
use App\Models\TeamRoute;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Teams')]
class Overzicht extends Component
{
    public string $search = '';

    /** Gekozen route; leeg = alle routes. Wordt onthouden in de sessie. */
    public string $routeId = '';

    public function mount(): void
    {
        $user = auth()->user();

        // Een verslaggever ziet altijd alleen zijn eigen route.
        $this->routeId = $user->hasRole(Role::Verslaggever)
            ? (string) $user->team_route_id
            : (string) session('teamatlas.route', '');
    }

    public function updatedRouteId(): void
    {
        if (! auth()->user()->hasRole(Role::Verslaggever)) {
            session(['teamatlas.route' => $this->routeId]);
        }
    }

    public function render()
    {
        $user = auth()->user();
        $isReporter = $user->hasRole(Role::Verslaggever);
        $routeId = $isReporter ? (string) $user->team_route_id : $this->routeId;

        $teams = Team::query()
            ->with('route')
            ->withSum('results', 'amount_cents')
            ->when($isReporter, fn ($q) => $q->where('team_route_id', $user->team_route_id ?: 0))
            ->when(! $isReporter && $routeId !== '', fn ($q) => $q->where('team_route_id', $routeId))
            ->when($this->search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$this->search}%")
                ->orWhere('hometown', 'like', "%{$this->search}%")
                ->orWhere('start_number', 'like', "%{$this->search}%")))
            ->orderBy('name')
            ->get();

        return view('livewire.teamatlas.overzicht', [
            'teams' => $teams,
            'routes' => TeamRoute::orderBy('sort_order')->orderBy('name')->get(),
            'isReporter' => $isReporter,
            'canEdit' => $user->hasRole(Role::Redactie, Role::Eindredactie),
        ]);
    }
}
