<?php

namespace App\Rundown\Actions;

use App\Events\InboxUpdated;
use App\Models\Caller;

/** Een inbeller die in Luci Live aan de lijn hangt. Luci Live toont niet wie het is: de regie kiest de verslaggever. */
final class CreateCaller
{
    /** @param  array{reporter_id?: ?int, line?: ?string, location?: ?string, topic?: ?string, dj_note?: ?string}  $attributes */
    public function __invoke(array $attributes): Caller
    {
        $caller = Caller::create($attributes);

        InboxUpdated::dispatch();

        return $caller;
    }
}
