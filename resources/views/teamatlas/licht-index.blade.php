<x-layouts.mobile title="Teamatlas">
    <form method="GET" action="{{ route('teams.licht') }}" class="flex gap-2">
        <input name="q" value="{{ $search }}" type="search" placeholder="Zoek team, woonplaats of nummer"
               class="min-w-0 flex-1 rounded-md border border-line bg-white px-4 py-3 text-lg">
        <button class="rounded-md bg-navy px-4 py-3 font-bold text-white">Zoek</button>
    </form>

    <ul class="flex flex-col gap-2">
        @forelse ($teams as $team)
            <li>
                <a href="{{ route('teams.licht.show', $team) }}" class="flex items-center gap-3 rounded-md border border-line bg-white p-4">
                    <span class="min-w-0 flex-1">
                        <span class="block text-lg font-bold leading-tight">{{ $team->name }}</span>
                        <span class="block text-sm text-muted">{{ $team->hometown ?: 'Woonplaats onbekend' }} · {{ $team->route?->name ?? 'geen route' }}</span>
                    </span>
                    @if ($team->start_number)<span class="rounded bg-navy px-2 py-0.5 text-sm font-semibold text-white">{{ $team->start_number }}</span>@endif
                </a>
            </li>
        @empty
            <li class="rounded-md border border-line bg-white p-4 text-muted">Geen teams gevonden.</li>
        @endforelse
    </ul>

    <a href="{{ route('insturen.create') }}" class="text-center font-semibold text-roparun">← Terug naar insturen</a>
</x-layouts.mobile>
