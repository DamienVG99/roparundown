<?php

namespace App\Livewire\Schermen;

use App\Rundown\Timeline;
use Livewire\Attributes\On;
use Livewire\Component;

/** Groot donker scherm voor de redactie-tv: nu live, hierna, volgend nieuws. */
class Redactie extends Component
{
    use LoadsTimeline;

    #[On('echo-private:rundown,.rundown.updated')]
    public function refresh(): void
    {
        // Livewire rendert opnieuw.
    }

    public function render()
    {
        $entries = $this->entries();
        $upcoming = $this->upcoming($entries);

        return view('livewire.schermen.redactie', [
            'live' => $this->liveEntry($entries),
            'next' => $upcoming[0] ?? null,
            'later' => array_slice($upcoming, 1, 4),
            'news' => Timeline::nextAnchor($entries),
        ])->layout('components.layouts.display', ['title' => 'Redactiescherm']);
    }
}
