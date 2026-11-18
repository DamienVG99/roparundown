<?php

namespace App\Livewire\Schermen;

use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Events\RundownUpdated;
use App\Models\RundownItem;
use Livewire\Attributes\On;
use Livewire\Component;

/** Dashboard voor nieuwslezers: komende bulletins, verwachte tijd en eigen lengte invoeren. */
class Nieuwslezer extends Component
{
    use LoadsTimeline;

    /** Vrije invoer in minuten per item (voor als de snelknoppen niet passen). */
    public array $minutes = [];

    #[On('echo-private:rundown,.rundown.updated')]
    public function refresh(): void
    {
        // Livewire rendert opnieuw.
    }

    public function setDuration(int $itemId, int $seconds): void
    {
        $item = $this->editableItem($itemId);
        $seconds = max(30, min($seconds, 15 * 60));

        $item->update([
            'reader_duration_seconds' => $seconds,
            'news_reader_id' => $item->news_reader_id ?? auth()->id(),
        ]);

        unset($this->minutes[$itemId]);
        RundownUpdated::dispatch('nieuwslezer-lengte');
    }

    public function setCustomDuration(int $itemId): void
    {
        $minutes = (float) str_replace(',', '.', (string) ($this->minutes[$itemId] ?? 0));

        if ($minutes > 0) {
            $this->setDuration($itemId, (int) round($minutes * 60));
        }
    }

    public function ready(int $itemId): void
    {
        $item = $this->editableItem($itemId);

        $item->update([
            'reader_ready_at' => $item->reader_ready_at ? null : now(), // nog een keer klikken haalt het weg
            'news_reader_id' => $item->news_reader_id ?? auth()->id(),
        ]);

        RundownUpdated::dispatch('nieuwslezer-klaar');
    }

    private function editableItem(int $id): RundownItem
    {
        // Alleen het live nieuws van Roparun Radio dat nog niet begonnen is.
        return RundownItem::query()
            ->where('type', ItemType::NewsRr)
            ->where('status', ItemStatus::Planned)
            ->findOrFail($id);
    }

    public function render()
    {
        $entries = $this->entries();

        $bulletins = array_values(array_filter(
            $entries,
            fn ($e) => $e->item->type->isNews() && in_array($e->item->status, [ItemStatus::Planned, ItemStatus::Live], true),
        ));

        return view('livewire.schermen.nieuwslezer', [
            'bulletins' => array_slice($bulletins, 0, 4),
        ])->layout('components.layouts.display', ['title' => 'Nieuwslezers', 'suffix' => 'Nieuws']);
    }
}
