{{-- DJ-scherm: regienotitie en wie er aan de lijn staat. --}}
<div wire:poll.10s class="flex flex-1 flex-col gap-6" x-data="{ now: Date.now() }" x-init="setInterval(() => now = Date.now(), 1000)">
    <section class="rounded-md bg-night-card p-8">
        @if ($live)
            <div class="flex items-center gap-4">
                <span class="heading-roparun rounded bg-live px-4 py-1 text-3xl">Nu live</span>
                <span class="text-2xl text-white/70">{{ $live->item->type->label() }}</span>
            </div>
            <h1 class="heading-roparun mt-4 text-6xl leading-none">{{ $live->item->title }}</h1>
        @elseif ($next)
            <span class="heading-roparun text-3xl text-white/60">Hierna</span>
            <h1 class="heading-roparun mt-4 text-6xl leading-none">{{ $next->item->title }}</h1>
            <p class="mt-2 text-2xl text-white/70">{{ $next->item->type->label() }} · rond {{ $next->expectedStart->format('H:i') }}</p>
        @else
            <h1 class="heading-roparun text-5xl text-white/70">Niets gepland</h1>
        @endif
    </section>

    {{-- Aan de lijn --}}
    @if ($onLine)
        <section class="rounded-md bg-roparun p-8">
            <h2 class="heading-roparun text-3xl">Aan de lijn</h2>
            <p class="mt-3 text-6xl font-bold leading-none">{{ $onLine->reporter?->name ?? 'Onbekende inbeller' }}</p>
            <p class="mt-3 text-3xl">
                @if ($onLine->location) {{ $onLine->location }} @endif
                @if ($onLine->topic) · {{ $onLine->topic }} @endif
                @if ($onLine->line) · lijn {{ $onLine->line }} @endif
            </p>
        </section>
    @endif

    {{-- Notitie van de regie --}}
    @php $note = trim(($onLine?->dj_note ?? '')."\n".($focus?->item->note ?? '')); @endphp
    <section class="flex-1 rounded-md border-4 border-pennant bg-night-card p-8">
        <h2 class="heading-roparun text-3xl text-pennant">Notitie van de regie</h2>
        @if ($note !== '')
            <p class="mt-4 whitespace-pre-line text-5xl font-semibold leading-snug">{{ $note }}</p>
        @else
            <p class="mt-4 text-3xl text-white/50">Geen notitie</p>
        @endif
    </section>

    @if ($live && $next)
        <section class="rounded-md bg-night-card p-6">
            <p class="text-xl uppercase tracking-wide text-white/60">Hierna</p>
            <p class="heading-roparun text-4xl">{{ $next->item->title }} <span class="text-2xl normal-case not-italic text-white/60">· {{ $next->item->type->label() }}</span></p>
            @if ($next->item->caller?->dj_note || $next->item->note)
                <p class="mt-2 whitespace-pre-line text-2xl text-pennant">{{ trim($next->item->caller?->dj_note."\n".$next->item->note) }}</p>
            @endif
        </section>
    @endif

    @if (count($later))
        <ul class="divide-y divide-white/10 text-2xl">
            @foreach ($later as $entry)
                <li class="flex gap-4 py-2">
                    <span class="w-20 tabular-nums text-white/60">{{ $entry->expectedStart->format('H:i') }}</span>
                    <span>{{ $entry->item->title }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</div>
