@php use App\Livewire\Teamatlas\Money; @endphp
<div class="mx-auto max-w-6xl">
    <div class="flex flex-wrap items-end justify-between gap-3 print:hidden">
        <div>
            <a href="{{ route('teams.index') }}" class="text-sm font-semibold text-roparun hover:text-navy">← Teams</a>
            <h1 class="heading-roparun mt-2 text-3xl">Eventlijst</h1>
        </div>
        <div class="flex gap-3 text-sm font-semibold">
            <a href="{{ route('teams.kalender') }}" class="text-roparun hover:text-navy">Kalender</a>
            <a href="{{ $exportUrl }}" class="text-roparun hover:text-navy">Download als CSV</a>
            <button onclick="window.print()" class="rounded bg-live px-4 py-2 text-white hover:opacity-90">Printen</button>
        </div>
    </div>

    <div class="mt-4 flex flex-wrap items-end gap-3 print:hidden">
        <label class="text-sm font-semibold">Jaar
            <select wire:model.live="year" class="mt-1 block rounded border border-line bg-white px-3 py-2 font-normal">
                <option value="">Alle jaren</option>
                @foreach ($years as $y)<option value="{{ $y }}">{{ $y }}</option>@endforeach
            </select>
        </label>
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

    <p class="mt-4 text-sm text-muted">{{ $events->count() }} event(s), op datum.</p>

    <table class="mt-2 w-full overflow-hidden rounded-md border border-line bg-white text-left">
        <thead class="bg-surface text-sm text-muted">
            <tr><th class="px-4 py-2">Datum</th><th class="px-4 py-2">Event</th><th class="px-4 py-2">Team</th><th class="px-4 py-2">Route</th><th class="px-4 py-2">Locatie</th><th class="px-4 py-2 text-right">Opbrengst</th></tr>
        </thead>
        <tbody>
            @forelse ($events as $e)
                <tr wire:key="event-{{ $e->id }}" class="border-t border-line">
                    <td class="whitespace-nowrap px-4 py-2 font-semibold text-navy">{{ $e->starts_at->translatedFormat('D j M Y, H:i') }}</td>
                    <td class="px-4 py-2">{{ $e->title }} @if ($e->is_highlight)<span class="ml-1 rounded bg-pennant px-1.5 text-xs font-bold uppercase text-white">Uitgelicht</span>@endif</td>
                    <td class="px-4 py-2"><a href="{{ route('teams.show', $e->team) }}" class="text-roparun hover:text-navy print:text-navy">{{ $e->team->name }}</a></td>
                    <td class="px-4 py-2 text-muted">{{ $e->team->route?->name }}</td>
                    <td class="px-4 py-2 text-muted">{{ $e->location }}</td>
                    <td class="px-4 py-2 text-right">{{ Money::format($e->amount_cents) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-6 text-muted">Geen events gevonden.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
