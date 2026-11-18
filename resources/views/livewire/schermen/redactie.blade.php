{{-- Redactie-tv: groot, donker, op afstand te lezen. Live via Reverb, wire:poll als terugval. --}}
<div wire:poll.15s class="flex flex-1 flex-col gap-6" x-data="{ now: Date.now() }" x-init="setInterval(() => now = Date.now(), 1000)">
    @php
        $fmt = fn (int $s) => intdiv(abs($s), 60).':'.str_pad((string) (abs($s) % 60), 2, '0', STR_PAD_LEFT);
    @endphp

    {{-- Nu live --}}
    <section class="rounded-md bg-night-card p-8">
        @if ($live)
            @php $item = $live->item; @endphp
            <div class="flex items-center gap-4">
                <span class="heading-roparun rounded bg-live px-4 py-1 text-3xl">Nu live</span>
                <span class="text-2xl text-white/70">{{ $item->type->label() }}</span>
            </div>
            <h1 class="heading-roparun mt-4 text-7xl leading-none">{{ $item->title }}</h1>
            @if ($item->caller)
                <p class="mt-3 text-3xl text-white/80">
                    {{ $item->caller->reporter?->name ?? 'Inbeller' }}@if ($item->caller->location) · {{ $item->caller->location }}@endif
                </p>
            @endif

            <div class="mt-8" x-data="{ start: {{ $item->started_at?->getTimestampMs() ?? 'null' }}, planned: {{ $item->effectiveDurationSeconds() }} }">
                <div class="flex items-baseline gap-4">
                    <span class="font-display text-8xl font-bold tabular-nums"
                          x-text="start ? (() => { const s = Math.max(0, Math.floor((now - start) / 1000)); return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0'); })() : '0:00'">0:00</span>
                    <span class="text-3xl text-white/70">van ± {{ $fmt($item->effectiveDurationSeconds()) }} gepland</span>
                </div>
                <div class="mt-4 h-4 overflow-hidden rounded bg-white/15">
                    <div class="h-full bg-roparun"
                         :class="start && (now - start) / 1000 > planned ? '!bg-pennant' : ''"
                         :style="'width:' + (start ? Math.min(100, ((now - start) / 1000) / planned * 100) : 0) + '%'"></div>
                </div>
                <p class="mt-3 text-2xl text-pennant" x-show="start && (now - start) / 1000 > planned" x-cloak>
                    Loopt uit, dat is prima. Een goed gesprek kap je niet af.
                </p>
            </div>
        @else
            <span class="heading-roparun text-3xl text-white/60">Nu live</span>
            <h1 class="heading-roparun mt-4 text-6xl leading-none text-white/70">Er is op dit moment niets gestart</h1>
        @endif
    </section>

    <div class="grid flex-1 gap-6 lg:grid-cols-2">
        {{-- Hierna --}}
        <section class="rounded-md bg-night-card p-8">
            <h2 class="heading-roparun text-3xl text-white/70">Hierna</h2>
            @if ($next)
                <p class="heading-roparun mt-3 text-5xl leading-none">{{ $next->item->title }}</p>
                <p class="mt-2 text-2xl text-white/70">
                    {{ $next->item->type->label() }} · rond {{ $next->expectedStart->format('H:i') }}
                </p>
                @if ($next->item->caller?->reporter)
                    <p class="mt-1 text-2xl text-white/80">{{ $next->item->caller->reporter->name }}@if ($next->item->caller->location) · {{ $next->item->caller->location }}@endif</p>
                @endif
            @else
                <p class="mt-3 text-3xl text-white/60">Niets meer gepland</p>
            @endif

            @if (count($later))
                <ul class="mt-8 divide-y divide-white/10 text-2xl">
                    @foreach ($later as $entry)
                        <li class="flex items-baseline gap-4 py-2">
                            <span class="w-20 tabular-nums text-white/60">{{ $entry->expectedStart->format('H:i') }}</span>
                            <span class="flex-1">{{ $entry->item->title }}</span>
                            <span class="text-lg text-white/50">{{ $entry->item->type->label() }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Volgend nieuws --}}
        <section class="rounded-md bg-night-card p-8">
            <h2 class="heading-roparun text-3xl text-white/70">Volgend nieuws</h2>
            @if ($news)
                @php
                    $deviation = $news->anchorDeviationSeconds();
                    $inWindow = $news->withinAnchorWindow();
                @endphp
                <p class="heading-roparun mt-3 text-5xl leading-none">{{ $news->item->title }}</p>
                <p class="mt-4 font-display text-8xl font-bold tabular-nums">{{ $news->expectedStart->format('H:i') }}</p>
                <p class="mt-2 text-2xl text-white/70">
                    Richttijd {{ $news->item->anchor_at->format('H:i') }}
                    @if ($deviation !== null && abs($deviation) >= 30)
                        · {{ $deviation > 0 ? 'ca. '.$fmt($deviation).' later' : 'ca. '.$fmt($deviation).' eerder' }}
                    @endif
                </p>

                <div class="mt-6 rounded bg-white/10 p-5">
                    <p class="text-xl uppercase tracking-wide text-white/60">Speelruimte tot nieuws</p>
                    @if ($news->slackSeconds !== null && $news->slackSeconds >= 0)
                        <p class="font-display text-5xl font-bold tabular-nums">{{ $fmt($news->slackSeconds) }}</p>
                    @else
                        <p class="text-3xl font-semibold text-pennant">Nieuws schuift buiten zijn venster, schakel met de regie</p>
                    @endif
                </div>

                @if ($news->item->reader_duration_seconds)
                    <p class="mt-4 text-2xl text-white/80">
                        Nieuwslezer verwacht {{ $fmt($news->item->reader_duration_seconds) }}
                        @if ($news->item->reader_ready_at) · staat klaar in de studio @endif
                    </p>
                @endif
            @else
                <p class="mt-3 text-3xl text-white/60">Geen nieuws meer gepland</p>
            @endif
        </section>
    </div>
</div>
