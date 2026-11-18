<?php

namespace Tests\Feature\Schermen;

use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Enums\Role;
use App\Livewire\Schermen\Nieuwslezer;
use App\Models\Caller;
use App\Models\RundownHour;
use App\Models\RundownItem;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SchermenTest extends TestCase
{
    use RefreshDatabase;

    private RundownHour $hour;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(now()->startOfHour()->addMinutes(10));
        $this->hour = RundownHour::create(['starts_at' => now()->startOfHour()]);
    }

    private function item(ItemType $type, string $title, int $position, array $extra = []): RundownItem
    {
        return RundownItem::create(array_merge([
            'rundown_hour_id' => $this->hour->id,
            'position' => $position,
            'type' => $type,
            'title' => $title,
            'planned_duration_seconds' => 180,
        ], $extra));
    }

    private function news(array $extra = []): RundownItem
    {
        return $this->item(ItemType::NewsRr, 'Roparun Radio Nieuws', 9, array_merge([
            'anchor_at' => now()->startOfHour()->addMinutes(30),
            'anchor_window_seconds' => 180,
        ], $extra));
    }

    public function test_redactie_screen_shows_live_next_and_news(): void
    {
        $this->item(ItemType::Fixed, 'Tussenstand', 1, ['status' => ItemStatus::Live, 'started_at' => now()->subMinutes(2)]);
        $this->item(ItemType::Fixed, 'Verkeersinfo', 2);
        $this->news();

        $this->actingAs(User::factory()->role(Role::Redactie)->create())
            ->get(route('schermen.redactie'))
            ->assertOk()
            ->assertSeeInOrder(['Nu live', 'Tussenstand', 'Hierna', 'Verkeersinfo', 'Volgend nieuws', 'Roparun Radio Nieuws'])
            ->assertSee('Speelruimte');
    }

    public function test_redactie_screen_copes_with_empty_rundown(): void
    {
        $this->actingAs(User::factory()->role(Role::Redactie)->create())
            ->get(route('schermen.redactie'))
            ->assertOk()
            ->assertSee('niets gestart');
    }

    public function test_dj_sees_caller_and_notes(): void
    {
        $caller = Caller::create([
            'reporter_id' => User::factory()->role(Role::Verslaggever)->create(['name' => 'Anouk de Vries'])->id,
            'location' => 'Rouen', 'topic' => 'Aankomst', 'dj_note' => 'Vraag naar de regen',
        ]);
        $this->item(ItemType::Caller, 'Anouk bij Rouen', 1, ['status' => ItemStatus::Live, 'started_at' => now(), 'caller_id' => $caller->id, 'note' => 'Even bedanken']);

        $this->actingAs(User::factory()->role(Role::Dj)->create())
            ->get(route('schermen.dj'))
            ->assertOk()
            ->assertSee('Aan de lijn')
            ->assertSee('Anouk de Vries')
            ->assertSee('Vraag naar de regen')
            ->assertSee('Even bedanken');
    }

    public function test_roles_are_enforced(): void
    {
        $this->actingAs(User::factory()->role(Role::Verslaggever)->create())->get(route('schermen.redactie'))->assertForbidden();
        $this->actingAs(User::factory()->role(Role::Redactie)->create())->get(route('schermen.dj'))->assertForbidden();
        $this->actingAs(User::factory()->role(Role::Dj)->create())->get(route('schermen.nieuws'))->assertForbidden();
    }

    public function test_newsreader_sets_expected_length_and_ready(): void
    {
        $reader = User::factory()->role(Role::Nieuwslezer)->create();
        $news = $this->news();

        Livewire::actingAs($reader)->test(Nieuwslezer::class)
            ->assertSee('Ik sta klaar in de studio')
            ->call('setDuration', $news->id, 300)
            ->call('ready', $news->id);

        $news->refresh();
        $this->assertSame(300, $news->reader_duration_seconds);
        $this->assertSame(300, $news->effectiveDurationSeconds());
        $this->assertNotNull($news->reader_ready_at);
        $this->assertSame($reader->id, $news->news_reader_id);
    }

    public function test_custom_minutes_and_bounds(): void
    {
        $reader = User::factory()->role(Role::Nieuwslezer)->create();
        $news = $this->news();

        Livewire::actingAs($reader)->test(Nieuwslezer::class)
            ->set("minutes.{$news->id}", '3,5')
            ->call('setCustomDuration', $news->id);
        $this->assertSame(210, $news->refresh()->reader_duration_seconds);

        Livewire::actingAs($reader)->test(Nieuwslezer::class)->call('setDuration', $news->id, 99999);
        $this->assertSame(900, $news->refresh()->reader_duration_seconds);
    }

    public function test_newsreader_cannot_change_started_or_prerecorded_news(): void
    {
        $reader = User::factory()->role(Role::Nieuwslezer)->create();
        $live = $this->news(['status' => ItemStatus::Live, 'started_at' => now()]);
        $nos = $this->item(ItemType::NewsNos, 'NOS Nieuws', 1);

        foreach ([$live, $nos] as $item) {
            try {
                Livewire::actingAs($reader)->test(Nieuwslezer::class)->call('setDuration', $item->id, 120);
                $this->fail('Wijzigen had geweigerd moeten worden.');
            } catch (ModelNotFoundException) {
                $this->assertNull($item->refresh()->reader_duration_seconds);
            }
        }
    }
}
