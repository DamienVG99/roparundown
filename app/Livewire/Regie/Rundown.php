<?php

namespace App\Livewire\Regie;

use App\Enums\ItemStatus;
use App\Models\RundownItem;
use App\Rundown\Actions\FinishItem;
use App\Rundown\Actions\MoveItem;
use App\Rundown\Actions\SkipItem;
use App\Rundown\Actions\StartItem;
use App\Rundown\Actions\UpdateItem;
use App\Rundown\RundownQuery;
use App\Rundown\Timeline;
use App\Rundown\TimelineEntry;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Het rundownscherm van de regie: live stand, schuiven, starten, afronden en notities.
 */
#[Layout('components.layouts.app')]
#[Title('Rundown')]
class Rundown extends Component
{
    public ?int $editingId = null;

    public string $editTitle = '';

    public string $editDuration = '';

    public string $editNote = '';

    /** @return list<TimelineEntry> */
    #[Computed]
    public function entries(): array
    {
        return RundownQuery::timeline(now());
    }

    /** Entries per uur, in uitzendvolgorde. @return Collection<int, Collection<int, TimelineEntry>> */
    #[Computed]
    public function hours(): Collection
    {
        return collect($this->entries)->groupBy(fn (TimelineEntry $e) => $e->item->rundown_hour_id);
    }

    #[Computed]
    public function live(): ?TimelineEntry
    {
        return collect($this->entries)->first(fn (TimelineEntry $e) => $e->item->status === ItemStatus::Live);
    }

    /** Het eerstvolgende geplande item na "nu". */
    #[Computed]
    public function next(): ?TimelineEntry
    {
        return collect($this->entries)->first(fn (TimelineEntry $e) => $e->item->status === ItemStatus::Planned);
    }

    #[Computed]
    public function nextNews(): ?TimelineEntry
    {
        return Timeline::nextAnchor($this->entries);
    }

    /** Vrije blokken die nog kunnen worden gevuld (voor de inbellers). */
    #[Computed]
    public function flexBlocks(): Collection
    {
        return collect($this->entries)->filter(
            fn (TimelineEntry $e) => $e->item->type->value === 'flex' && $e->item->status === ItemStatus::Planned && $e->item->planned_duration_seconds > 0
        )->values();
    }

    public function start(int $id): void
    {
        (new StartItem)(RundownItem::findOrFail($id));
        $this->refresh();
    }

    public function finish(int $id): void
    {
        (new FinishItem)(RundownItem::findOrFail($id));
        $this->refresh();
    }

    public function skip(int $id): void
    {
        (new SkipItem)(RundownItem::findOrFail($id));
        $this->refresh();
    }

    /** Aangeroepen door de sleeplijst: zet item $id in uur $hourId vóór item $beforeId (null = achteraan). */
    public function move(int $id, int $hourId, ?int $beforeId = null): void
    {
        (new MoveItem)(RundownItem::findOrFail($id), $hourId, $beforeId);
        $this->refresh();
    }

    public function edit(int $id): void
    {
        $item = RundownItem::findOrFail($id);
        $seconds = $item->effectiveDurationSeconds();

        $this->editingId = $id;
        $this->editTitle = $item->title;
        $this->editDuration = intdiv($seconds, 60).':'.str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT);
        $this->editNote = $item->note ?? '';
    }

    public function cancelEdit(): void
    {
        $this->reset('editingId', 'editTitle', 'editDuration', 'editNote');
    }

    public function save(): void
    {
        $seconds = UpdateItem::parseDuration($this->editDuration);
        $this->validate(['editTitle' => 'required|string|max:120', 'editNote' => 'nullable|string|max:500']);

        if ($seconds === null) {
            $this->addError('editDuration', 'Vul een duur in als minuten:seconden, bijvoorbeeld 3:30.');

            return;
        }

        (new UpdateItem)(RundownItem::findOrFail($this->editingId), [
            'title' => $this->editTitle,
            'planned_duration_seconds' => $seconds,
            'note' => $this->editNote !== '' ? $this->editNote : null,
        ]);

        $this->cancelEdit();
        $this->refresh();
    }

    /** Andere regisseurs, de inbellers en de Reverb-melding komen hier samen. */
    #[On('echo-private:rundown,.rundown.updated')]
    #[On('rundown-changed')]
    public function refresh(): void
    {
        unset($this->entries, $this->hours, $this->live, $this->next, $this->nextNews, $this->flexBlocks);
    }

    public function render()
    {
        return view('livewire.regie.rundown');
    }
}
