<?php

namespace App\Livewire\Insturen;

use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Enums\SubmissionStatus;
use App\Events\InboxUpdated;
use App\Models\RundownItem;
use App\Models\Submission;
use App\Rundown\Actions\PlaceInFlexBlock;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Inbox voor de regie: ingestuurde items beluisteren/bekijken, beoordelen en in een vrij blok zetten.
 */
#[Layout('components.layouts.app')]
#[Title('Inbox')]
class Inbox extends Component
{
    /** 'open' = nog niet in de rundown, 'alles' = ook geplaatst en gearchiveerd. */
    public string $filter = 'open';

    public ?int $selectedId = null;

    // Formulier "in vrij blok zetten".
    public ?int $flexId = null;

    public int $minutes = 3;

    public int $seconds = 0;

    public string $note = '';

    public function select(int $id): void
    {
        $this->selectedId = $id;
        $submission = Submission::with('files')->findOrFail($id);

        // Regie-notitie begint met de context van de verslaggever; duur met de som van de bestanden.
        $total = (int) $submission->files->sum('duration_seconds');
        $total = $total > 0 ? $total : 180;
        $this->minutes = intdiv($total, 60);
        $this->seconds = $total % 60;
        $this->note = '';
        $this->flexId = $this->flexBlocks()->first()?->id;
    }

    public function markReviewed(int $id): void
    {
        $this->setStatus($id, SubmissionStatus::Reviewed);
    }

    public function archive(int $id): void
    {
        $this->setStatus($id, SubmissionStatus::Archived);
    }

    public function restore(int $id): void
    {
        $this->setStatus($id, SubmissionStatus::New);
    }

    public function place(): void
    {
        $this->validate([
            'flexId' => ['required', 'integer'],
            'minutes' => ['required', 'integer', 'min:0', 'max:60'],
            'seconds' => ['required', 'integer', 'min:0', 'max:59'],
            'note' => ['nullable', 'string', 'max:500'],
        ], attributes: ['flexId' => 'vrij blok']);

        $submission = Submission::findOrFail($this->selectedId);
        $flex = RundownItem::findOrFail($this->flexId);
        $duration = $this->minutes * 60 + $this->seconds;

        if ($duration < 1) {
            $this->addError('minutes', 'Geef een lengte op.');

            return;
        }

        try {
            (new PlaceInFlexBlock)($flex, [
                'type' => ItemType::Submission,
                'title' => $submission->title,
                'planned_duration_seconds' => $duration,
                'note' => $this->note !== '' ? $this->note : $submission->context,
                'submission_id' => $submission->id,
            ]);
        } catch (\InvalidArgumentException $e) {
            $this->addError('flexId', $e->getMessage());

            return;
        }

        $submission->update(['status' => SubmissionStatus::Scheduled]);
        InboxUpdated::dispatch();
    }

    #[On('echo-private:inbox,.inbox.updated')]
    public function refreshInbox(): void
    {
        // Herrenderen is genoeg.
    }

    /** Komende, nog niet begonnen vrije blokken waar iets in past. @return Collection<int, RundownItem> */
    private function flexBlocks(): Collection
    {
        return RundownItem::query()
            ->select('rundown_items.*')
            ->join('rundown_hours', 'rundown_hours.id', '=', 'rundown_items.rundown_hour_id')
            ->where('rundown_items.type', ItemType::Flex->value)
            ->where('rundown_items.status', ItemStatus::Planned->value)
            ->where('rundown_items.planned_duration_seconds', '>', 0)
            ->where('rundown_hours.starts_at', '>=', now()->startOfHour())
            ->orderBy('rundown_hours.starts_at')
            ->orderBy('rundown_items.position')
            ->with('hour')
            ->limit(12)
            ->get();
    }

    private function setStatus(int $id, SubmissionStatus $status): void
    {
        Submission::whereKey($id)->update(['status' => $status]);
        InboxUpdated::dispatch();
    }

    public function render()
    {
        $submissions = Submission::query()
            ->with(['reporter', 'files'])
            ->when($this->filter === 'open', fn ($q) => $q->whereIn('status', [
                SubmissionStatus::Uploading->value, SubmissionStatus::New->value, SubmissionStatus::Reviewed->value,
            ]))
            ->latest()
            ->limit(100)
            ->get();

        return view('livewire.insturen.inbox', [
            'submissions' => $submissions,
            'selected' => $this->selectedId ? Submission::with(['reporter', 'files'])->find($this->selectedId) : null,
            'flexBlocks' => $this->flexBlocks(),
        ]);
    }
}
