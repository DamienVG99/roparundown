<?php

namespace App\Livewire\Teamatlas;

use App\Enums\Role;
use App\Models\TeamRoute;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Routes')]
class Routes extends Component
{
    public string $name = '';

    public function add(): void
    {
        $this->validate(['name' => ['required', 'string', 'max:80']], [], ['name' => 'naam']);

        TeamRoute::create(['name' => $this->name, 'sort_order' => (int) TeamRoute::max('sort_order') + 1]);
        $this->reset('name');
    }

    public function rename(int $id, string $name): void
    {
        if (trim($name) !== '') {
            TeamRoute::whereKey($id)->update(['name' => trim($name)]);
        }
    }

    public function delete(int $id): void
    {
        // Teams en verslaggevers raken hun route kwijt (nullOnDelete), er gaat niets verloren.
        TeamRoute::whereKey($id)->delete();
    }

    public function setReporterRoute(int $userId, string $routeId): void
    {
        User::where('role', Role::Verslaggever)->whereKey($userId)
            ->update(['team_route_id' => $routeId === '' ? null : (int) $routeId]);
    }

    public function render()
    {
        return view('livewire.teamatlas.routes', [
            'routes' => TeamRoute::withCount('teams')->orderBy('sort_order')->orderBy('name')->get(),
            'reporters' => User::where('role', Role::Verslaggever)->orderBy('name')->get(),
        ]);
    }
}
