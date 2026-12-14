<?php

namespace Database\Seeders;

use App\Models\Team;
use App\Models\TeamRoute;
use Illuminate\Database\Seeder;

/** Demo-gegevens voor de teamatlas: php artisan db:seed --class=TeamatlasSeeder */
class TeamatlasSeeder extends Seeder
{
    public function run(): void
    {
        $route = TeamRoute::create(['name' => 'Route A', 'sort_order' => 1]);
        TeamRoute::create(['name' => 'Route B', 'sort_order' => 2]);

        $team = Team::create([
            'team_route_id' => $route->id,
            'name' => 'Team Zonnebloem',
            'hometown' => 'Utrecht',
            'start_number' => '12',
            'description' => 'Demo-team met een paar jaar historie.',
            'captain_name' => 'Anouk de Vries',
            'captain_phone' => '06 12345678',
            'captain_email' => 'anouk@example.nl',
        ]);

        $year = now()->year;
        $team->events()->create(['title' => 'Benefietveiling', 'starts_at' => "$year-03-14 20:00", 'location' => 'Utrecht', 'amount_cents' => 900000, 'is_highlight' => true]);
        $team->events()->create(['title' => 'Bingoavond', 'starts_at' => "$year-02-02 19:30", 'location' => 'Utrecht', 'amount_cents' => 150000]);
        $team->results()->create(['year' => $year - 2, 'amount_cents' => 1100000]);
        $team->results()->create(['year' => $year - 1, 'amount_cents' => 1450000]);
        $team->stories()->create(['member_name' => 'Piet', 'title' => 'Voor zijn zus', 'label' => 'Persoonlijke motivatie', 'body' => 'Demo-verhaal.']);
        $team->historyEntries()->create(['year' => 2015, 'title' => 'Eerste deelname', 'body' => 'Met vijf collega\'s begonnen.']);
        $team->passages()->create(['checkpoint' => 'Doorkomst Antwerpen', 'expected_at' => "$year-05-15 14:30"]);
        $team->chequeHandovers()->create(['scheduled_at' => "$year-05-17 16:00", 'location' => 'Finish Rotterdam']);
    }
}
