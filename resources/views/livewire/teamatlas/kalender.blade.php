<div class="mx-auto max-w-7xl">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <a href="{{ route('teams.index') }}" class="text-sm font-semibold text-roparun hover:text-navy">← Teams</a>
            <h1 class="heading-roparun mt-2 text-3xl">Kalender · {{ $first->translatedFormat('F Y') }}</h1>
        </div>
        <div class="flex items-center gap-2 text-sm font-semibold">
            <button wire:click="shift(-1)" class="rounded border border-line bg-white px-3 py-2 hover:bg-surface" aria-label="Vorige maand">←</button>
            <button wire:click="today" class="rounded border border-line bg-white px-3 py-2 hover:bg-surface">Vandaag</button>
            <button wire:click="shift(1)" class="rounded border border-line bg-white px-3 py-2 hover:bg-surface" aria-label="Volgende maand">→</button>
            <a href="{{ route('teams.events') }}" class="ml-2 text-roparun hover:text-navy">Eventlijst</a>
        </div>
    </div>

    <div class="mt-4 flex flex-wrap items-end gap-3">
        <label class="text-sm font-semibold">Route
            <select wire:model.live="routeId" class="mt-1 block rounded border border-line bg-white px-3 py-2 font-normal">
                <option value="">Alle routes</option>
                @foreach ($routes as $route)<option value="{{ $route->id }}">{{ $route->name }}</option>@endforeach
            </select>
        </label>
        <label class="min-w-48 flex-1 text-sm font-semibold">Zoeken
            <input wire:model.live.debounce.200ms="search" type="search" placeholder="Event, team of locatie" class="mt-1 block w-full rounded border border-line bg-white px-3 py-2 font-normal">
        </label>
        <label class="flex items-center gap-2 pb-2 text-sm"><input wire:model.live="onlyHighlights" type="checkbox"> Alleen uitgelichte events</label>
    </div>

    <p class="mt-4 text-sm text-muted">{{ $count }} event(s) in deze maand.</p>

    <div class="mt-2 overflow-x-auto">
        <div class="grid min-w-[56rem] grid-cols-7 overflow-hidden rounded-md border border-line bg-white">
            @foreach (['Ma', 'Di', 'Wo', 'Do', 'Vr', 'Za', 'Zo'] as $label)
                <div class="bg-surface px-2 py-2 text-sm font-semibold text-muted">{{ $label }}</div>
            @endforeach
            @foreach ($weeks as $week)
                @foreach ($week as $day)
                    @php $dayEvents = $events->get($day->toDateString(), collect()); @endphp
                    <div wire:key="dag-{{ $day->toDateString() }}" class="min-h-28 border-t border-l border-line p-1.5 {{ $day->isSameMonth($first) ? '' : 'bg-surface/60' }}">
                        <div class="mb-1 text-xs font-semibold {{ $day->isToday() ? 'inline-block rounded bg-roparun px-1.5 text-white' : ($day->isSameMonth($first) ? 'text-navy' : 'text-muted') }}">{{ $day->day }}</div>
                        @foreach ($dayEvents as $e)
                            <a wire:key="ev-{{ $e->id }}" href="{{ route('teams.show', $e->team) }}" title="{{ $e->team->name }} · {{ $e->title }}{{ $e->location ? ' · '.$e->location : '' }}"
                               class="mb-1 block truncate rounded px-1.5 py-0.5 text-xs {{ $e->is_highlight ? 'bg-pennant text-white' : 'bg-roparun/10 text-navy' }} hover:opacity-80">
                                <span class="font-semibold">{{ $e->starts_at->format('H:i') }}</span> {{ $e->team->name }}: {{ $e->title }}
                            </a>
                        @endforeach
                    </div>
                @endforeach
            @endforeach
        </div>
    </div>
</div>
