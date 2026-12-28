<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Team;
use Illuminate\Http\Request;

/**
 * Lichte teamatlas voor onderweg: gewone server-gerenderde pagina's (geen Livewire-verbinding),
 * zodat ze snel laden en ook op een zwakke verbinding werken. Verslaggevers zien alleen hun eigen route.
 */
class TeamatlasLichtController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));

        $teams = Team::query()
            ->with('route')
            ->when($user->hasRole(Role::Verslaggever), fn ($q) => $q->where('team_route_id', $user->team_route_id ?: 0))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('hometown', 'like', "%{$search}%")
                ->orWhere('start_number', 'like', "%{$search}%")))
            ->orderBy('name')
            ->get();

        return view('teamatlas.licht-index', ['teams' => $teams, 'search' => $search]);
    }

    public function show(Request $request, Team $team)
    {
        $user = $request->user();

        if ($user->hasRole(Role::Verslaggever)) {
            abort_unless($user->team_route_id && $user->team_route_id === $team->team_route_id, 403);
        }

        return view('teamatlas.licht-show', [
            'team' => $team->load('route'),
            'passages' => $team->passages,
        ]);
    }
}
