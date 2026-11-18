<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Wordt verstuurd na elke wijziging in de rundown (schuiven, starten, notitie, lengte nieuwslezer).
 * Alle schermen luisteren hierop en halen daarna zelf de nieuwe stand op.
 *
 * Bewust zonder inhoud: zo hoeven de schermen niet te weten wat er veranderd is.
 */
class RundownUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public string $reason = 'updated') {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('rundown')];
    }

    public function broadcastAs(): string
    {
        return 'rundown.updated';
    }
}
