<?php

namespace App\Livewire\Schermen;

use App\Enums\ItemType;
use Livewire\Attributes\On;
use Livewire\Component;

/** DJ-scherm: wat er nu is, wie aan de lijn staat en de notitie van de regie. */
class Dj extends Component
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
        $live = $this->liveEntry($entries);
        $next = $upcoming[0] ?? null;

        // De notitie hoort bij het item dat nu live is, anders bij het volgende.
        $focus = $live ?? $next;

        return view('livewire.schermen.dj', [
            'live' => $live,
            'next' => $next,
            'focus' => $focus,
            'later' => array_slice($upcoming, 1, 3),
            'onLine' => $focus && $focus->item->type === ItemType::Caller ? $focus->item->caller : null,
        ])->layout('components.layouts.display', ['title' => 'DJ-scherm', 'suffix' => 'DJ']);
    }
}
