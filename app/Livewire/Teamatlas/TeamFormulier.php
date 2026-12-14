<?php

namespace App\Livewire\Teamatlas;

use App\Models\Team;
use App\Models\TeamRoute;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
#[Title('Team bewerken')]
class TeamFormulier extends Component
{
    use WithFileUploads;

    public ?Team $team = null;

    public string $name = '';

    public string $routeId = '';

    public string $hometown = '';

    public string $startNumber = '';

    public string $description = '';

    public string $website = '';

    public string $notes = '';

    public string $captainName = '';

    public string $captainPhone = '';

    public string $captainEmail = '';

    public $photo = null;

    public function mount(?Team $team = null): void
    {
        if ($team?->exists) {
            $this->team = $team;
            $this->name = $team->name;
            $this->routeId = (string) $team->team_route_id;
            $this->hometown = (string) $team->hometown;
            $this->startNumber = (string) $team->start_number;
            $this->description = (string) $team->description;
            $this->website = (string) $team->website;
            $this->notes = (string) $team->notes;
            $this->captainName = (string) $team->captain_name;
            $this->captainPhone = (string) $team->captain_phone;
            $this->captainEmail = (string) $team->captain_email;
        }
    }

    public function save()
    {
        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'routeId' => ['nullable', 'exists:team_routes,id'],
            'hometown' => ['nullable', 'string', 'max:120'],
            'startNumber' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:5000'],
            'website' => ['nullable', 'url', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'captainName' => ['nullable', 'string', 'max:120'],
            'captainPhone' => ['nullable', 'string', 'max:40'],
            'captainEmail' => ['nullable', 'email', 'max:255'],
            'photo' => ['nullable', 'image', 'max:4096'],
        ], [], [
            'name' => 'naam', 'routeId' => 'route', 'hometown' => 'woonplaats', 'startNumber' => 'startnummer',
            'description' => 'omschrijving', 'captainName' => 'naam captain', 'captainPhone' => 'telefoon', 'captainEmail' => 'e-mail',
        ]);

        $data = [
            'team_route_id' => $this->routeId ?: null,
            'name' => $this->name,
            'hometown' => $this->hometown ?: null,
            'start_number' => $this->startNumber ?: null,
            'description' => $this->description ?: null,
            'website' => $this->website ?: null,
            'notes' => $this->notes ?: null,
            'captain_name' => $this->captainName ?: null,
            'captain_phone' => $this->captainPhone ?: null,
            'captain_email' => $this->captainEmail ?: null,
        ];

        if ($this->photo) {
            if ($this->team?->captain_photo_path) {
                Storage::disk('public')->delete($this->team->captain_photo_path);
            }
            $data['captain_photo_path'] = $this->photo->store('teamatlas', 'public');
        }

        $team = Team::updateOrCreate(['id' => $this->team?->id], $data);

        return redirect()->route('teams.show', $team);
    }

    public function delete()
    {
        if ($this->team) {
            $this->team->delete();
        }

        return redirect()->route('teams.index');
    }

    public function render()
    {
        return view('livewire.teamatlas.team-formulier', [
            'routes' => TeamRoute::orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }
}
