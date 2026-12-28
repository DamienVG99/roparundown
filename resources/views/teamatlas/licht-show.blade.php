<x-layouts.mobile :title="$team->name">
    <p class="text-muted">
        {{ $team->hometown ?: 'Woonplaats onbekend' }} · {{ $team->route?->name ?? 'geen route' }}
        @if ($team->start_number) · startnummer {{ $team->start_number }} @endif
    </p>

    <section class="rounded-md border border-line bg-white p-4">
        <h2 class="heading-roparun text-xl">Doorkomsten</h2>
        <ul class="mt-2 space-y-2">
            @forelse ($passages as $p)
                <li>
                    <div class="font-semibold">{{ $p->checkpoint }}</div>
                    <div class="text-sm text-muted">
                        Verwacht {{ $p->expected_at->translatedFormat('D H:i') }}
                        @if ($p->actual_at) · <span class="font-semibold text-navy">Gepasseerd {{ $p->actual_at->format('H:i') }}</span>@endif
                        @if ($p->note) · {{ $p->note }}@endif
                    </div>
                </li>
            @empty
                <li class="text-muted">Nog geen doorkomsten ingevuld.</li>
            @endforelse
        </ul>
    </section>

    @if ($team->description || $team->website)
        <section class="rounded-md border border-line bg-white p-4">
            <h2 class="heading-roparun text-xl">Over het team</h2>
            @if ($team->description)<p class="mt-2 whitespace-pre-line">{{ $team->description }}</p>@endif
            @if ($team->website)<p class="mt-2 break-all"><a href="{{ $team->website }}" target="_blank" rel="noopener" class="font-semibold text-roparun underline">{{ $team->website }}</a></p>@endif
        </section>
    @endif

    <a href="{{ route('teams.licht') }}" class="text-center font-semibold text-roparun">← Alle teams</a>
</x-layouts.mobile>
