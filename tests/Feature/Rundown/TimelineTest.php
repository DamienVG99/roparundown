<?php

namespace Tests\Feature\Rundown;

use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Models\RundownItem;
use App\Rundown\Timeline;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class TimelineTest extends TestCase
{
    private function item(ItemType $type, int $seconds, array $extra = []): RundownItem
    {
        return new RundownItem(array_merge([
            'type' => $type,
            'title' => $type->label(),
            'planned_duration_seconds' => $seconds,
            'status' => ItemStatus::Planned,
        ], $extra));
    }

    private function at(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse("2027-05-15 {$time}");
    }

    public function test_items_without_anchor_follow_each_other(): void
    {
        $entries = Timeline::compute([
            $this->item(ItemType::Fixed, 120),
            $this->item(ItemType::Caller, 180),
        ], $this->at('14:00:00'));

        $this->assertEquals($this->at('14:00:00'), $entries[0]->expectedStart);
        $this->assertEquals($this->at('14:02:00'), $entries[1]->expectedStart);
        $this->assertEquals($this->at('14:05:00'), $entries[1]->expectedEnd);
    }

    public function test_live_item_may_run_over_and_pushes_the_rest(): void
    {
        $now = $this->at('14:06:00');
        $entries = Timeline::compute([
            $this->item(ItemType::Caller, 180, ['status' => ItemStatus::Live, 'started_at' => $this->at('14:00:00')]),
            $this->item(ItemType::Fixed, 60),
        ], $now);

        // Gepland tot 14:03, maar het interview loopt nog: het volgende item schuift mee.
        $this->assertEquals($now, $entries[0]->expectedEnd);
        $this->assertEquals($now, $entries[1]->expectedStart);
    }

    public function test_overrun_shrinks_flex_blocks_before_the_news(): void
    {
        $now = $this->at('14:15:00');
        $entries = Timeline::compute([
            $this->item(ItemType::Caller, 300, ['status' => ItemStatus::Live, 'started_at' => $this->at('14:00:00')]),
            $this->item(ItemType::Flex, 900),
            $this->item(ItemType::Fixed, 300),
            $this->item(ItemType::NewsRr, 180, ['anchor_at' => $this->at('14:30:00'), 'anchor_window_seconds' => 180]),
        ], $now);

        // Interview gepland tot 14:05 maar loopt nog om 14:15: het vrije blok krimpt van 15 naar 10 min, nieuws blijft op 14:30.
        $this->assertEquals(600, $entries[1]->durationSeconds);
        $this->assertEquals($this->at('14:30:00'), $entries[3]->expectedStart);
        $this->assertTrue($entries[3]->withinAnchorWindow());
        // Speelruimte: nog 10 min vrij blok + 3 min venster.
        $this->assertEquals(780, $entries[3]->slackSeconds);
    }

    public function test_news_is_late_when_flex_is_exhausted(): void
    {
        $entries = Timeline::compute([
            $this->item(ItemType::Caller, 1500),
            $this->item(ItemType::Flex, 120),
            $this->item(ItemType::Fixed, 300),
            $this->item(ItemType::NewsRr, 180, ['anchor_at' => $this->at('14:30:00'), 'anchor_window_seconds' => 180]),
        ], $this->at('14:00:00'));

        // 25 + 5 = 30 min zonder vrij blok: vrij blok gaat naar 0, nieuws precies op 14:30.
        $this->assertEquals(0, $entries[1]->durationSeconds);
        $this->assertEquals($this->at('14:30:00'), $entries[3]->expectedStart);
        $this->assertEquals(180, $entries[3]->slackSeconds);
    }

    public function test_news_outside_window_when_running_very_late(): void
    {
        $entries = Timeline::compute([
            $this->item(ItemType::Caller, 2100),
            $this->item(ItemType::NewsRr, 180, ['anchor_at' => $this->at('14:30:00'), 'anchor_window_seconds' => 180]),
        ], $this->at('14:00:00'));

        $this->assertEquals($this->at('14:35:00'), $entries[1]->expectedStart);
        $this->assertSame(300, $entries[1]->anchorDeviationSeconds());
        $this->assertFalse($entries[1]->withinAnchorWindow());
        $this->assertSame(-120, $entries[1]->slackSeconds);
    }

    public function test_early_arrival_stretches_last_flex_block(): void
    {
        $entries = Timeline::compute([
            $this->item(ItemType::Flex, 300),
            $this->item(ItemType::Fixed, 300),
            $this->item(ItemType::NewsNos, 300, ['anchor_at' => $this->at('15:00:00'), 'anchor_window_seconds' => 180]),
        ], $this->at('14:40:00'));

        $this->assertEquals(900, $entries[0]->durationSeconds);
        $this->assertEquals($this->at('15:00:00'), $entries[2]->expectedStart);
    }

    public function test_reader_duration_overrides_planned_duration(): void
    {
        $entries = Timeline::compute([
            $this->item(ItemType::NewsRr, 180, ['reader_duration_seconds' => 210]),
            $this->item(ItemType::Fixed, 60),
        ], $this->at('14:30:00'));

        $this->assertEquals($this->at('14:33:30'), $entries[1]->expectedStart);
    }

    public function test_skipped_items_are_ignored(): void
    {
        $entries = Timeline::compute([
            $this->item(ItemType::Fixed, 120, ['status' => ItemStatus::Skipped]),
            $this->item(ItemType::Fixed, 60),
        ], $this->at('14:00:00'));

        $this->assertCount(1, $entries);
        $this->assertEquals($this->at('14:00:00'), $entries[0]->expectedStart);
    }
}
