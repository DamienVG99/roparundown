<?php

namespace Tests\Feature\Regie;

use App\Enums\CallerStatus;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Enums\Role;
use App\Events\RundownUpdated;
use App\Livewire\Regie\Callers;
use App\Livewire\Regie\Rundown;
use App\Models\Caller;
use App\Models\RundownHour;
use App\Models\RundownItem;
use App\Models\User;
use App\Rundown\Actions\MoveItem;
use App\Rundown\Actions\UpdateItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Tests\TestCase;

class RegieRundownTest extends TestCase
{
    use RefreshDatabase;

    private RundownHour $hour;

    private RundownItem $jingle;

    private RundownItem $flex;

    private RundownItem $news;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo('2027-05-15 14:10:00');

        $this->hour = RundownHour::create(['starts_at' => '2027-05-15 14:00:00']);
        $this->jingle = $this->item(0, ItemType::Fixed, 'Jingle', 120);
        $this->flex = $this->item(1, ItemType::Flex, 'Vrij blok', 600);
        $this->news = $this->item(2, ItemType::NewsRr, 'Roparun Radio Nieuws', 180, ['anchor_at' => '2027-05-15 14:30:00', 'anchor_window_seconds' => 180]);
    }

    private function item(int $position, ItemType $type, string $title, int $seconds, array $extra = []): RundownItem
    {
        return $this->hour->items()->create([
            'position' => $position, 'type' => $type, 'title' => $title, 'planned_duration_seconds' => $seconds,
        ] + $extra);
    }

    private function regie(): User
    {
        return User::factory()->role(Role::Regie)->create();
    }

    public function test_page_shows_the_rundown(): void
    {
        $this->actingAs($this->regie())->get(route('regie.rundown'))
            ->assertOk()
            ->assertSeeLivewire(Rundown::class)
            ->assertSee('Jingle')
            ->assertSee('Roparun Radio Nieuws');
    }

    public function test_only_regie_may_open_the_page(): void
    {
        $this->actingAs(User::factory()->role(Role::Dj)->create())->get(route('regie.rundown'))->assertForbidden();
    }

    public function test_start_makes_item_live_and_finishes_the_previous_one(): void
    {
        Event::fake([RundownUpdated::class]);
        $component = Livewire::actingAs($this->regie())->test(Rundown::class);

        $component->call('start', $this->jingle->id);
        $this->assertSame(ItemStatus::Live, $this->jingle->fresh()->status);
        $this->assertNotNull($this->jingle->fresh()->started_at);

        $component->call('start', $this->flex->id);
        $this->assertSame(ItemStatus::Done, $this->jingle->fresh()->status);
        $this->assertNotNull($this->jingle->fresh()->ended_at);
        $this->assertSame(ItemStatus::Live, $this->flex->fresh()->status);

        $component->call('finish', $this->flex->id);
        $this->assertSame(ItemStatus::Done, $this->flex->fresh()->status);
        Event::assertDispatched(RundownUpdated::class);
    }

    public function test_skip_marks_item_skipped(): void
    {
        Livewire::actingAs($this->regie())->test(Rundown::class)->call('skip', $this->jingle->id);

        $this->assertSame(ItemStatus::Skipped, $this->jingle->fresh()->status);
    }

    public function test_move_reorders_within_an_hour(): void
    {
        $extra = $this->item(3, ItemType::Fixed, 'Verkeer', 120);

        Livewire::actingAs($this->regie())->test(Rundown::class)
            ->call('move', $extra->id, $this->hour->id, $this->jingle->id);

        $this->assertSame(['Verkeer', 'Jingle', 'Vrij blok', 'Roparun Radio Nieuws'], $this->hour->items()->pluck('title')->all());
        $this->assertSame([0, 1, 2, 3], $this->hour->items()->pluck('position')->all());
    }

    public function test_move_to_end_and_to_another_hour(): void
    {
        $next = RundownHour::create(['starts_at' => '2027-05-15 15:00:00']);
        $other = $next->items()->create(['position' => 0, 'type' => ItemType::Fixed, 'title' => 'Andere', 'planned_duration_seconds' => 60]);

        (new MoveItem)($this->jingle, $next->id, null);

        $this->assertSame(['Andere', 'Jingle'], $next->items()->pluck('title')->all());
        $this->assertSame(['Vrij blok', 'Roparun Radio Nieuws'], $this->hour->items()->pluck('title')->all());
        $this->assertSame([0, 1], $this->hour->items()->pluck('position')->all());
        $this->assertSame(0, $other->fresh()->position);
    }

    public function test_news_and_started_items_cannot_be_moved(): void
    {
        $this->assertFalse((new MoveItem)($this->news, $this->hour->id, $this->jingle->id));

        $this->jingle->update(['status' => ItemStatus::Live]);
        $this->assertFalse((new MoveItem)($this->jingle, $this->hour->id, null));
        $this->assertSame(0, $this->jingle->fresh()->position);
    }

    public function test_edit_updates_title_duration_and_note(): void
    {
        Livewire::actingAs($this->regie())->test(Rundown::class)
            ->call('edit', $this->flex->id)
            ->assertSet('editDuration', '10:00')
            ->set('editTitle', 'Interview Joost')
            ->set('editDuration', '3:30')
            ->set('editNote', 'Even over de fietstocht beginnen')
            ->call('save')
            ->assertSet('editingId', null);

        $this->flex->refresh();
        $this->assertSame('Interview Joost', $this->flex->title);
        $this->assertSame(210, $this->flex->planned_duration_seconds);
        $this->assertSame('Even over de fietstocht beginnen', $this->flex->note);
    }

    public function test_invalid_duration_is_refused(): void
    {
        Livewire::actingAs($this->regie())->test(Rundown::class)
            ->call('edit', $this->flex->id)
            ->set('editDuration', 'lang')
            ->call('save')
            ->assertHasErrors('editDuration');

        $this->assertSame(600, $this->flex->fresh()->planned_duration_seconds);
    }

    public function test_parse_duration(): void
    {
        $this->assertSame(210, UpdateItem::parseDuration('3:30'));
        $this->assertSame(150, UpdateItem::parseDuration('2,5'));
        $this->assertSame(180, UpdateItem::parseDuration('3'));
        $this->assertNull(UpdateItem::parseDuration('3:75'));
        $this->assertNull(UpdateItem::parseDuration('abc'));
    }

    public function test_caller_is_created_and_placed_in_a_flex_block(): void
    {
        $joost = User::factory()->role(Role::Verslaggever)->create(['name' => 'Joost']);
        $regie = $this->regie();

        Livewire::actingAs($regie)->test(Callers::class)
            ->set('reporterId', $joost->id)
            ->set('line', '2')
            ->set('location', 'Rouen')
            ->set('topic', 'Pech bij kilometer 40')
            ->set('djNote', 'Vraag naar de pech')
            ->call('add')
            ->assertHasNoErrors();

        $caller = Caller::firstOrFail();
        $this->assertSame(CallerStatus::Waiting, $caller->status);

        Livewire::actingAs($regie)->test(Callers::class)->call('place', $caller->id);

        $item = RundownItem::where('caller_id', $caller->id)->firstOrFail();
        $this->assertSame(ItemType::Caller, $item->type);
        $this->assertSame('Vraag naar de pech', $item->note);
        $this->assertStringContainsString('Joost', $item->title);
        $this->assertSame(420, $this->flex->fresh()->planned_duration_seconds); // 600 - 180
        $this->assertSame(CallerStatus::Scheduled, $caller->fresh()->status);
    }

    public function test_reporter_is_required_for_a_caller(): void
    {
        Livewire::actingAs($this->regie())->test(Callers::class)
            ->set('line', '1')
            ->call('add')
            ->assertHasErrors('reporterId');

        $this->assertSame(0, Caller::count());
    }

    public function test_caller_item_lifecycle_updates_caller_status(): void
    {
        $caller = Caller::create(['reporter_id' => User::factory()->role(Role::Verslaggever)->create()->id]);
        $regie = $this->regie();

        Livewire::actingAs($regie)->test(Callers::class)->call('place', $caller->id);
        $item = RundownItem::where('caller_id', $caller->id)->firstOrFail();

        $page = Livewire::actingAs($regie)->test(Rundown::class);
        $page->call('start', $item->id);
        $this->assertSame(CallerStatus::OnAir, $caller->fresh()->status);

        $page->call('finish', $item->id);
        $this->assertSame(CallerStatus::Done, $caller->fresh()->status);
    }

    public function test_skipping_a_caller_item_puts_them_back_on_the_line(): void
    {
        $caller = Caller::create([]);
        Livewire::actingAs($this->regie())->test(Callers::class)->call('place', $caller->id);
        $item = RundownItem::where('caller_id', $caller->id)->firstOrFail();

        Livewire::actingAs($this->regie())->test(Rundown::class)->call('skip', $item->id);

        $this->assertSame(CallerStatus::Waiting, $caller->fresh()->status);
    }

    public function test_note_on_scheduled_caller_updates_item_and_caller(): void
    {
        $caller = Caller::create(['dj_note' => 'oud']);
        Livewire::actingAs($this->regie())->test(Callers::class)
            ->call('place', $caller->id)
            ->call('saveNote', $caller->id, 'Nieuwe notitie');

        $this->assertSame('Nieuwe notitie', RundownItem::where('caller_id', $caller->id)->first()->note);
        $this->assertSame('Nieuwe notitie', $caller->fresh()->dj_note);
    }
}
