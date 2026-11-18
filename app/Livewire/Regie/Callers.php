<?php

namespace App\Livewire\Regie;

use App\Enums\CallerStatus;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Enums\Role;
use App\Models\Caller;
use App\Models\RundownItem;
use App\Models\User;
use App\Rundown\Actions\CreateCaller;
use App\Rundown\Actions\PlaceCaller;
use App\Rundown\Actions\UpdateItem;
use App\Rundown\RundownQuery;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * Paneel "aan de lijn": wie hangt er in Luci Live, wie is het, en waar zetten we diegene neer.
 */
class Callers extends Component
{
    #[Validate('required|exists:users,id', message: 'Kies welke verslaggever dit is.')]
    public ?int $reporterId = null;

    #[Validate('nullable|string|max:20')]
    public string $line = '';

    #[Validate('nullable|string|max:120')]
    public string $location = '';

    #[Validate('nullable|string|max:160')]
    public string $topic = '';

    #[Validate('nullable|string|max:500')]
    public string $djNote = '';

    /** Gekozen vrij blok per inbeller: [callerId => itemId]. */
    public array $target = [];

    /** @return Collection<int, User> */
    #[Computed]
    public function reporters(): Collection
    {
        return User::where('role', Role::Verslaggever->value)->orderBy('name')->get();
    }

    /** @return Collection<int, Caller> */
    #[Computed]
    public function waiting(): Collection
    {
        return Caller::with('reporter')->where('status', CallerStatus::Waiting->value)->oldest()->get();
    }

    /** @return Collection<int, Caller> */
    #[Computed]
    public function scheduled(): Collection
    {
        return Caller::with(['reporter', 'rundownItem'])
            ->whereIn('status', [CallerStatus::Scheduled->value, CallerStatus::OnAir->value])
            ->oldest()->get();
    }

    /** Geplande vrije blokken met verwachte starttijd. @return Collection<int, \App\Rundown\TimelineEntry> */
    #[Computed]
    public function flexBlocks(): Collection
    {
        return collect(RundownQuery::timeline(now()))->filter(
            fn ($e) => $e->item->type === ItemType::Flex && $e->item->status === ItemStatus::Planned && $e->item->planned_duration_seconds > 0
        )->values();
    }

    public function add(): void
    {
        $this->validate();

        (new CreateCaller)([
            'reporter_id' => $this->reporterId,
            'line' => $this->line ?: null,
            'location' => $this->location ?: null,
            'topic' => $this->topic ?: null,
            'dj_note' => $this->djNote ?: null,
        ]);

        $this->reset('reporterId', 'line', 'location', 'topic', 'djNote');
    }

    public function place(int $callerId): void
    {
        $flexId = $this->target[$callerId] ?? $this->flexBlocks->first()?->item->id;
        $flex = $flexId ? RundownItem::find($flexId) : null;

        if (! $flex || $flex->status !== ItemStatus::Planned) {
            $this->addError("target.$callerId", 'Kies eerst een vrij blok.');

            return;
        }

        (new PlaceCaller)(Caller::findOrFail($callerId), $flex);
        $this->dispatch('rundown-changed');
        unset($this->waiting, $this->scheduled, $this->flexBlocks);
    }

    public function remove(int $callerId): void
    {
        Caller::whereKey($callerId)->where('status', CallerStatus::Waiting->value)->delete();
        \App\Events\InboxUpdated::dispatch();
        unset($this->waiting);
    }

    /** Notitie voor de DJ bijwerken, ook als de inbeller al in de rundown staat. */
    public function saveNote(int $callerId, string $note): void
    {
        $caller = Caller::with('rundownItem')->findOrFail($callerId);
        $note = trim($note) !== '' ? trim($note) : null;

        if ($caller->rundownItem) {
            (new UpdateItem)($caller->rundownItem, ['note' => $note]);
            $this->dispatch('rundown-changed');
        } else {
            $caller->update(['dj_note' => $note]);
        }
    }

    #[On('echo-private:inbox,.inbox.updated')]
    #[On('rundown-changed')]
    #[On('echo-private:rundown,.rundown.updated')]
    public function refresh(): void
    {
        unset($this->waiting, $this->scheduled, $this->flexBlocks);
    }

    public function render()
    {
        return view('livewire.regie.callers');
    }
}
