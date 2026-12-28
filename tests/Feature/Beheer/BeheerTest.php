<?php

namespace Tests\Feature\Beheer;

use App\Enums\ItemType;
use App\Enums\Role;
use App\Livewire\Beheer\Gebruikers;
use App\Livewire\Beheer\Uursjablonen;
use App\Livewire\Beheer\VasteItems;
use App\Models\FixedItem;
use App\Models\HourTemplate;
use App\Models\RundownHour;
use App\Models\Setting;
use App\Models\User;
use App\Livewire\Beheer\Uitzending;
use App\Rundown\RundownGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BeheerTest extends TestCase
{
    use RefreshDatabase;

    private function boss(): User
    {
        return User::factory()->role(Role::Eindredactie)->create();
    }

    public function test_only_eindredactie_can_open_beheer(): void
    {
        $regie = User::factory()->role(Role::Regie)->create();

        foreach (['vaste-items', 'uursjablonen', 'gebruikers'] as $page) {
            $this->actingAs($regie)->get(route("beheer.$page"))->assertForbidden();
            $this->actingAs($this->boss())->get(route("beheer.$page"))->assertOk();
        }
    }

    public function test_fixed_item_crud(): void
    {
        Livewire::actingAs($this->boss())->test(VasteItems::class)
            ->set('name', 'Verkeer')->set('type', 'fixed')->set('duration', '2:30')
            ->call('save')->assertHasNoErrors();

        $item = FixedItem::firstWhere('name', 'Verkeer');
        $this->assertSame(150, $item->default_duration_seconds);

        Livewire::actingAs($this->boss())->test(VasteItems::class)
            ->call('edit', $item->id)->set('duration', '3:00')->call('save')
            ->call('toggleActive', $item->id)->call('delete', $item->id);

        $this->assertDatabaseMissing('fixed_items', ['id' => $item->id]);
    }

    public function test_fixed_item_rejects_bad_duration_and_type(): void
    {
        Livewire::actingAs($this->boss())->test(VasteItems::class)
            ->set('name', 'X')->set('duration', 'abc')->call('save')->assertHasErrors('duration')
            ->set('duration', '1:00')->set('type', 'flex')->call('save')->assertHasErrors('type');
    }

    public function test_template_slots_can_be_added_moved_and_removed(): void
    {
        $nos = FixedItem::create(['name' => 'NOS', 'type' => ItemType::NewsNos, 'default_duration_seconds' => 300]);
        $boss = $this->boss();

        $component = Livewire::actingAs($boss)->test(Uursjablonen::class)
            ->call('createTemplate')
            ->set('newSlot', (string) $nos->id)->call('addSlot')
            ->set('newSlot', 'flex')->set('newDuration', '10:00')->call('addSlot');

        $template = HourTemplate::first();
        $this->assertTrue($template->is_default);
        $slots = $template->slots()->get();
        $this->assertSame([ItemType::NewsNos, ItemType::Flex], $slots->pluck('type')->all());
        $this->assertSame(0, $slots[0]->anchor_minute);

        $component->call('move', $slots[1]->id, -1);
        $this->assertSame(ItemType::Flex, $template->slots()->get()[0]->type);

        $component->call('editSlot', $slots[0]->id)->set('slotAnchor', '5')->set('slotDuration', '4:00')->call('saveSlot')->assertHasNoErrors();
        $this->assertSame(5, $slots[0]->fresh()->anchor_minute);

        $component->call('deleteSlot', $slots[1]->id);
        $this->assertSame(1, $template->slots()->count());
    }

    public function test_default_template_switch_and_duplicate(): void
    {
        $a = HourTemplate::create(['name' => 'A', 'is_default' => true]);
        $b = HourTemplate::create(['name' => 'B']);

        Livewire::actingAs($this->boss())->test(Uursjablonen::class)
            ->call('select', $b->id)->call('makeDefault')->call('duplicate');

        $this->assertTrue($b->fresh()->is_default);
        $this->assertFalse($a->fresh()->is_default);
        $this->assertSame(3, HourTemplate::count());
    }

    public function test_new_reporter_gets_a_login_link_that_works(): void
    {
        $component = Livewire::actingAs($this->boss())->test(Gebruikers::class)
            ->set('name', 'Joost')->set('role', 'verslaggever')->call('save')->assertHasNoErrors();

        $link = $component->get('link');
        $this->assertNotNull($link);

        $token = basename(parse_url($link, PHP_URL_PATH));
        $this->assertSame('Joost', User::findByLoginToken($token)?->name);
        $this->assertSame(Role::Verslaggever, User::firstWhere('name', 'Joost')->role);
    }

    public function test_studio_user_needs_email_and_password(): void
    {
        Livewire::actingAs($this->boss())->test(Gebruikers::class)
            ->set('name', 'Bas')->set('role', 'dj')->call('save')
            ->assertHasErrors(['email', 'password'])
            ->set('email', 'bas@example.test')->set('password', 'geheim1234')->call('save')->assertHasNoErrors();

        $this->assertSame(Role::Dj, User::firstWhere('email', 'bas@example.test')->role);
    }

    public function test_generator_rolls_out_default_template_idempotently(): void
    {
        $nos = FixedItem::create(['name' => 'NOS', 'type' => ItemType::NewsNos, 'default_duration_seconds' => 300]);
        $rr = FixedItem::create(['name' => 'RR Nieuws', 'type' => ItemType::NewsRr, 'default_duration_seconds' => 180]);
        $template = HourTemplate::create(['name' => 'Standaard', 'is_default' => true]);
        $template->slots()->create(['position' => 0, 'type' => ItemType::NewsNos, 'fixed_item_id' => $nos->id, 'title' => 'NOS', 'duration_seconds' => 300, 'anchor_minute' => 0]);
        $template->slots()->create(['position' => 1, 'type' => ItemType::Flex, 'title' => 'Vrij blok', 'duration_seconds' => 1500]);
        $template->slots()->create(['position' => 2, 'type' => ItemType::NewsRr, 'fixed_item_id' => $rr->id, 'title' => 'RR Nieuws', 'duration_seconds' => 180, 'anchor_minute' => 30]);

        $now = CarbonImmutable::parse('2026-11-18 14:20:00');
        $generator = new RundownGenerator;

        $this->assertSame(4, $generator->generateAhead($now, 3));
        $this->assertSame(0, $generator->generateAhead($now, 3));
        $this->assertSame(4, RundownHour::count());

        $hour = RundownHour::where('starts_at', '2026-11-18 14:00:00')->first();
        $items = $hour->items;
        $this->assertCount(3, $items);
        $this->assertSame('2026-11-18 14:30:00', $items[2]->anchor_at->format('Y-m-d H:i:s'));
        $this->assertSame(180, $items[2]->anchor_window_seconds);
        $this->assertNull($items[1]->anchor_at);
    }

    public function test_command_warns_without_default_template(): void
    {
        $this->artisan('rundown:genereer')->expectsOutputToContain('geen standaardsjabloon')->assertSuccessful();
        $this->assertSame(0, RundownHour::count());
    }

    public function test_generate_period_fills_all_hours_and_keeps_existing(): void
    {
        $template = HourTemplate::create(['name' => 'Standaard', 'is_default' => true]);
        $template->slots()->create(['position' => 0, 'type' => ItemType::Flex, 'title' => 'Vrij', 'duration_seconds' => 3600]);
        $generator = new RundownGenerator;

        // 14:30 t/m 17:00 = uren 14, 15 en 16.
        $start = CarbonImmutable::parse('2026-11-20 14:30:00');
        $end = CarbonImmutable::parse('2026-11-20 17:00:00');

        $existing = $generator->generateHour(CarbonImmutable::parse('2026-11-20 15:00:00'));
        $existing->items()->first()->update(['title' => 'Aangepast']);

        $this->assertSame(2, $generator->generatePeriod($start, $end));
        $this->assertSame(0, $generator->generatePeriod($start, $end));
        $this->assertSame(3, RundownHour::count());
        $this->assertSame('Aangepast', $existing->items()->first()->title);
    }

    public function test_command_uses_broadcast_period(): void
    {
        $template = HourTemplate::create(['name' => 'Standaard', 'is_default' => true]);
        $template->slots()->create(['position' => 0, 'type' => ItemType::Flex, 'title' => 'Vrij', 'duration_seconds' => 3600]);

        $this->artisan('rundown:genereer')->expectsOutputToContain('nog niet ingesteld')->assertSuccessful();

        Setting::put('broadcast_start', '2026-11-20 08:00:00');
        Setting::put('broadcast_end', '2026-11-20 12:00:00');
        $this->artisan('rundown:genereer')->expectsOutputToContain('4 uur/uren aangemaakt')->assertSuccessful();
        $this->assertSame(4, RundownHour::count());
    }

    public function test_uitzending_page_generates_all_hours(): void
    {
        $template = HourTemplate::create(['name' => 'Standaard', 'is_default' => true]);
        $template->slots()->create(['position' => 0, 'type' => ItemType::Flex, 'title' => 'Vrij', 'duration_seconds' => 3600]);

        Livewire::actingAs($this->boss())->test(Uitzending::class)
            ->set('start', '2026-11-20T08:00')
            ->set('end', '2026-11-20T11:00')
            ->call('generate')
            ->assertSee('3 uur/uren klaargezet');

        $this->assertSame(3, RundownHour::count());
        $this->assertNotNull(Setting::broadcastPeriod());
    }

    public function test_uitzending_add_hours_continues_after_last_hour(): void
    {
        $template = HourTemplate::create(['name' => 'Standaard', 'is_default' => true]);
        $template->slots()->create(['position' => 0, 'type' => ItemType::Flex, 'title' => 'Vrij', 'duration_seconds' => 3600]);

        Livewire::actingAs($this->boss())->test(Uitzending::class)
            ->call('addHours', 2)
            ->call('addHours', 3);

        $this->assertSame(5, RundownHour::count());
    }

    public function test_uitzending_requires_end_after_start(): void
    {
        Livewire::actingAs($this->boss())->test(Uitzending::class)
            ->set('start', '2026-11-20T10:00')
            ->set('end', '2026-11-20T09:00')
            ->call('save')
            ->assertHasErrors('end');
    }
}
