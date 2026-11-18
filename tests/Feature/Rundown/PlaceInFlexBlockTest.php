<?php

namespace Tests\Feature\Rundown;

use App\Enums\ItemType;
use App\Events\RundownUpdated;
use App\Models\RundownHour;
use App\Rundown\Actions\PlaceInFlexBlock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use InvalidArgumentException;
use Tests\TestCase;

class PlaceInFlexBlockTest extends TestCase
{
    use RefreshDatabase;

    public function test_item_goes_before_flex_block_and_flex_shrinks(): void
    {
        Event::fake([RundownUpdated::class]);

        $hour = RundownHour::create(['starts_at' => '2027-05-15 14:00:00']);
        $jingle = $hour->items()->create(['position' => 0, 'type' => ItemType::Fixed, 'title' => 'Jingle', 'planned_duration_seconds' => 60]);
        $flex = $hour->items()->create(['position' => 1, 'type' => ItemType::Flex, 'title' => 'Vrij blok', 'planned_duration_seconds' => 600]);
        $after = $hour->items()->create(['position' => 2, 'type' => ItemType::Fixed, 'title' => 'Verkeer', 'planned_duration_seconds' => 120]);

        $item = (new PlaceInFlexBlock)($flex, [
            'type' => ItemType::Caller,
            'title' => 'Inbeller: Mark',
            'planned_duration_seconds' => 240,
            'note' => 'Kort houden',
        ]);

        $this->assertSame(['Jingle', 'Inbeller: Mark', 'Vrij blok', 'Verkeer'], $hour->items()->pluck('title')->all());
        $this->assertSame(1, $item->position);
        $this->assertSame(360, $flex->fresh()->planned_duration_seconds);
        $this->assertSame(3, $after->fresh()->position);
        $this->assertSame(0, $jingle->fresh()->position);
        Event::assertDispatched(RundownUpdated::class);
    }

    public function test_only_flex_blocks_can_be_filled(): void
    {
        $hour = RundownHour::create(['starts_at' => '2027-05-15 14:00:00']);
        $fixed = $hour->items()->create(['position' => 0, 'type' => ItemType::Fixed, 'title' => 'Jingle', 'planned_duration_seconds' => 60]);

        $this->expectException(InvalidArgumentException::class);
        (new PlaceInFlexBlock)($fixed, ['type' => ItemType::Caller, 'title' => 'x', 'planned_duration_seconds' => 60]);
    }
}
