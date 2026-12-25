<div class="mx-auto max-w-6xl">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <h1 class="heading-roparun text-3xl">Teams</h1>
        @if ($canEdit)
            <div class="flex gap-3 text-sm font-semibold">
                <a href="{{ route('teams.kalender') }}" class="text-roparun hover:text-navy">Kalender</a>
                <a href="{{ route('teams.events') }}" class="text-roparun hover:text-navy">Eventlijst</a>
                <a href="{{ route('teams.routes') }}" class="text-roparun hover:text-navy">Routes en verslaggevers</a>
                <a href="{{ route('teams.nieuw') }}" class="rounded bg-live px-4 py-2 text-white hover:opacity-90">Nieuw team</a>
            </div>
        @endif
    </div>

    {{-- Route is het basisfilter. Een verslaggever ziet alleen zijn eigen route. --}}
    <div class="mt-4 flex flex-wrap gap-2" role="tablist" aria-label="Route">
        @if ($isReporter)
            <span class="rounded-full bg-navy px-4 py-1.5 text-sm font-semibold text-white">
                {{ $routes->firstWhere('id', auth()->user()->team_route_id)?->name ?? 'Geen route ingesteld' }}
            </span>
        @else
            <label class="cursor-pointer">
                <input type="radio" wire:model.live="routeId" value="" class="peer sr-only">
                <span class="block rounded-full border border-line bg-white px-4 py-1.5 text-sm font-semibold peer-checked:border-navy peer-checked:bg-navy peer-checked:text-white">Alle routes</span>
            </label>
            @foreach ($routes as $route)
                <label wire:key="route-{{ $route->id }}" class="cursor-pointer">
                    <input type="radio" wire:model.live="routeId" value="{{ $route->id }}" class="peer sr-only">
                    <span class="block rounded-full border border-line bg-white px-4 py-1.5 text-sm font-semibold peer-checked:border-navy peer-checked:bg-navy peer-checked:text-white">{{ $route->name }}</span>
                </label>
            @endforeach
        @endif
    </div>

    <input wire:model.live.debounce.200ms="search" type="search" placeholder="Zoek op teamnaam, woonplaats of startnummer"
           class="mt-4 w-full rounded border border-line bg-white px-4 py-3 text-lg" autofocus>

    <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($teams as $team)
            <a wire:key="team-{{ $team->id }}" href="{{ route('teams.show', $team) }}"
               class="block rounded-md border border-line bg-white p-4 hover:border-roparun">
                <div class="flex items-start justify-between gap-2">
                    <div class="text-lg font-bold leading-tight">{{ $team->name }}</div>
                    @if ($team->start_number)<span class="rounded bg-navy px-2 py-0.5 text-sm font-semibold text-white">{{ $team->start_number }}</span>@endif
                </div>
                <div class="mt-1 text-sm text-muted">{{ $team->hometown ?: 'Woonplaats onbekend' }} · {{ $team->route?->name ?? 'geen route' }}</div>
                @unless ($isReporter)
                    <div class="mt-3 text-sm text-muted">Totaal opgehaald <span class="font-semibold text-navy">{{ App\Livewire\Teamatlas\Money::format((int) $team->results_sum_amount_cents) }}</span></div>
                @endunless
            </a>
        @empty
            <p class="col-span-full rounded-md border border-line bg-white p-6 text-muted">Geen teams gevonden.</p>
        @endforelse
    </div>
</div>
