<?php

namespace Tests\Feature\Teamatlas;

use App\Enums\Role;
use App\Livewire\Teamatlas\Events;
use App\Livewire\Teamatlas\Inhoud;
use App\Livewire\Teamatlas\Kalender;
use App\Livewire\Teamatlas\Money;
use App\Livewire\Teamatlas\Overzicht;
use App\Livewire\Teamatlas\Pagina;
use App\Livewire\Teamatlas\Routes;
use App\Models\Team;
use App\Models\TeamRoute;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TeamatlasTest extends TestCase
{
    use RefreshDatabase;

    private function team(?TeamRoute $route = null, string $name = 'Team Zonnebloem'): Team
    {
        return Team::create([
            'team_route_id' => $route?->id,
            'name' => $name,
            'captain_name' => 'Anouk de Vries',
            'captain_phone' => '06 12345678',
            'captain_email' => 'anouk@example.nl',
        ]);
    }

    public function test_money_parse_and_format(): void
    {
        $this->assertSame(125050, Money::parse('1.250,50'));
        $this->assertSame(125000, Money::parse('1250'));
        $this->assertSame(125050, Money::parse('€ 1250.50'));
        $this->assertNull(Money::parse('abc'));
        $this->assertSame('€ 1.250', Money::format(125000));
        $this->assertSame('€ 1.250,50', Money::format(125050));
    }

    public function test_access_per_role(): void
    {
        $team = $this->team();

        foreach ([Role::Dj, Role::Nieuwslezer] as $role) {
            $this->actingAs(User::factory()->role($role)->create())->get(route('teams.index'))->assertForbidden();
            $this->actingAs(User::factory()->role($role)->create())->get(route('teams.show', $team))->assertForbidden();
        }

        $regie = User::factory()->role(Role::Regie)->create();
        $this->actingAs($regie)->get(route('teams.index'))->assertOk();
        $this->actingAs($regie)->get(route('teams.show', $team))->assertOk()->assertSee('06 12345678');
        // Regie bekijkt alleen.
        $this->actingAs($regie)->get(route('teams.nieuw'))->assertForbidden();
        $this->actingAs($regie)->get(route('teams.inhoud', $team))->assertForbidden();

        $redactie = User::factory()->role(Role::Redactie)->create();
        $this->actingAs($redactie)->get(route('teams.nieuw'))->assertOk();
        $this->actingAs($redactie)->get(route('teams.inhoud', $team))->assertOk();
        $this->actingAs($redactie)->get(route('teams.routes'))->assertOk();
    }

    public function test_reporter_sees_only_own_route_without_contact_details(): void
    {
        $mine = TeamRoute::create(['name' => 'Route A']);
        $other = TeamRoute::create(['name' => 'Route B']);
        $ownTeam = $this->team($mine, 'Eigen team');
        $otherTeam = $this->team($other, 'Ander team');

        $reporter = User::factory()->role(Role::Verslaggever)->create(['team_route_id' => $mine->id]);

        Livewire::actingAs($reporter)->test(Overzicht::class)
            ->assertSee('Eigen team')
            ->assertDontSee('Ander team');

        $this->actingAs($reporter)->get(route('teams.show', $ownTeam))
            ->assertOk()->assertDontSee('06 12345678')->assertDontSee('anouk@example.nl');
        $this->actingAs($reporter)->get(route('teams.show', $otherTeam))->assertForbidden();

        $noRoute = User::factory()->role(Role::Verslaggever)->create();
        $this->actingAs($noRoute)->get(route('teams.show', $ownTeam))->assertForbidden();
    }

    public function test_overview_filters_by_route_and_search(): void
    {
        $a = TeamRoute::create(['name' => 'Route A']);
        $b = TeamRoute::create(['name' => 'Route B']);
        $this->team($a, 'Alpha');
        $this->team($b, 'Bravo');
        $user = User::factory()->role(Role::Redactie)->create();

        Livewire::actingAs($user)->test(Overzicht::class)
            ->assertSee('Alpha')->assertSee('Bravo')
            ->set('routeId', (string) $a->id)
            ->assertSee('Alpha')->assertDontSee('Bravo')
            ->set('routeId', '')
            ->set('search', 'brav')
            ->assertSee('Bravo')->assertDontSee('Alpha');
    }

    public function test_team_page_shows_highlight_events_in_order_and_results(): void
    {
        $team = $this->team();
        $year = (int) now()->year;
        $team->events()->create(['title' => 'Late bingo', 'starts_at' => "$year-09-01 20:00", 'amount_cents' => 50000]);
        $team->events()->create(['title' => 'Grote veiling', 'starts_at' => "$year-03-01 20:00", 'amount_cents' => 900000, 'is_highlight' => true]);
        $team->results()->create(['year' => $year - 1, 'amount_cents' => 1250000]);
        $team->stories()->create(['member_name' => 'Piet', 'title' => 'Een bijzonder verhaal', 'body' => 'Tekst']);
        $team->historyEntries()->create(['year' => 2015, 'title' => 'Eerste deelname']);

        Livewire::actingAs(User::factory()->role(Role::Redactie)->create())->test(Pagina::class, ['team' => $team])
            ->assertSeeInOrder(['Grootste event', 'Grote veiling', 'Events in', 'Grote veiling', 'Late bingo'])
            ->assertSee('€ 12.500')
            ->assertSee('Een bijzonder verhaal')
            ->assertSee('Eerste deelname');
    }

    public function test_redactie_can_add_events_and_only_one_highlight_per_year(): void
    {
        $team = $this->team();
        $user = User::factory()->role(Role::Redactie)->create();
        $year = (int) now()->year;

        $component = Livewire::actingAs($user)->test(Inhoud::class, ['team' => $team]);
        foreach (['Eerste', 'Tweede'] as $title) {
            $component->set('form.title', $title)
                ->set('form.starts_at', "$year-05-01T20:00")
                ->set('form.amount_cents', '1.250,50')
                ->set('form.is_highlight', true)
                ->call('save')->assertHasNoErrors();
        }

        $this->assertSame(2, $team->events()->count());
        $this->assertSame(['Tweede'], $team->events()->where('is_highlight', true)->pluck('title')->all());
        $this->assertSame(125050, $team->events()->first()->amount_cents);
    }

    public function test_results_are_unique_per_year_and_money_is_validated(): void
    {
        $team = $this->team();
        $component = Livewire::actingAs(User::factory()->role(Role::Redactie)->create())
            ->test(Inhoud::class, ['team' => $team])->call('select', 'results');

        $component->set('form.year', 2024)->set('form.amount_cents', '1000')->call('save')->assertHasNoErrors();
        $component->set('form.year', 2024)->set('form.amount_cents', '2000')->call('save')->assertHasErrors('form.year');
        $component->set('form.year', 2025)->set('form.amount_cents', 'veel')->call('save')->assertHasErrors('form.amount_cents');
        $this->assertSame(1, $team->results()->count());
    }

    public function test_routes_can_be_created_and_assigned_to_reporters(): void
    {
        $reporter = User::factory()->role(Role::Verslaggever)->create();

        $component = Livewire::actingAs(User::factory()->role(Role::Redactie)->create())->test(Routes::class)
            ->set('name', 'Route A')->call('add');

        $route = TeamRoute::firstOrFail();
        $component->call('setReporterRoute', $reporter->id, (string) $route->id);
        $this->assertSame($route->id, $reporter->fresh()->team_route_id);
    }

    public function test_event_list_filters_and_exports_csv(): void
    {
        $a = TeamRoute::create(['name' => 'Route A']);
        $b = TeamRoute::create(['name' => 'Route B']);
        $teamA = $this->team($a, 'Alpha');
        $teamB = $this->team($b, 'Bravo');
        $teamA->events()->create(['title' => 'Bingo', 'starts_at' => '2027-03-01 20:00', 'amount_cents' => 150000]);
        $teamA->events()->create(['title' => 'Veiling', 'starts_at' => '2027-02-01 20:00']);
        $teamB->events()->create(['title' => 'Quiz', 'starts_at' => '2027-04-01 20:00']);
        $user = User::factory()->role(Role::Redactie)->create();

        Livewire::actingAs($user)->test(Events::class)
            ->set('year', '2027')->set('routeId', '')
            ->assertSeeInOrder(['Veiling', 'Bingo', 'Quiz'])
            ->set('routeId', (string) $a->id)
            ->assertDontSee('Quiz');

        $csv = $this->actingAs($user)->get(route('teams.events.export', ['year' => 2027, 'route' => $a->id]))
            ->assertOk()->streamedContent();
        $this->assertStringContainsString('Veiling;Alpha;"Route A"', $csv);
        $this->assertStringContainsString('1500,00', $csv);
        $this->assertStringNotContainsString('Quiz', $csv);

        $this->actingAs(User::factory()->role(Role::Verslaggever)->create())->get(route('teams.events'))->assertForbidden();
        $this->actingAs(User::factory()->role(Role::Regie)->create())->get(route('teams.events'))->assertOk();
    }

    public function test_calendar_shows_events_of_all_teams_per_month(): void
    {
        $a = TeamRoute::create(['name' => 'Route A']);
        $b = TeamRoute::create(['name' => 'Route B']);
        $this->team($a, 'Alpha')->events()->create(['title' => 'Bingo', 'starts_at' => '2027-03-01 20:00']);
        $this->team($b, 'Bravo')->events()->create(['title' => 'Quiz', 'starts_at' => '2027-03-31 19:30', 'is_highlight' => true]);
        $this->team($b, 'Charlie')->events()->create(['title' => 'Veiling', 'starts_at' => '2027-04-10 20:00']);
        $user = User::factory()->role(Role::Redactie)->create();

        Livewire::actingAs($user)->test(Kalender::class)
            ->set('month', '2027-03-01')
            ->assertSee('Bingo')->assertSee('Quiz')->assertDontSee('Veiling')
            ->set('routeId', (string) $a->id)
            ->assertSee('Bingo')->assertDontSee('Quiz')
            ->set('routeId', '')->call('shift', 1)
            ->assertSee('Veiling')->assertDontSee('Bingo');

        $this->actingAs(User::factory()->role(Role::Regie)->create())->get(route('teams.kalender'))->assertOk();
        $this->actingAs(User::factory()->role(Role::Verslaggever)->create())->get(route('teams.kalender'))->assertForbidden();
        $this->actingAs(User::factory()->role(Role::Dj)->create())->get(route('teams.kalender'))->assertForbidden();
    }
}
