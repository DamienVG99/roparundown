@php
    use App\Livewire\Teamatlas\Money;
    $team = $this->team;
    $maxResult = max(1, (int) $results->max('amount_cents'));
@endphp
<div class="mx-auto max-w-5xl space-y-6">
    <a href="{{ route('teams.index') }}" class="text-sm font-semibold text-roparun hover:text-navy">← Alle teams</a>

    {{-- Kop --}}
    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="heading-roparun text-4xl">{{ $team->name }}</h1>
            <p class="mt-1 text-muted">
                {{ $team->hometown ?: 'Woonplaats onbekend' }} · {{ $team->route?->name ?? 'geen route' }}
                @if ($team->start_number) · startnummer {{ $team->start_number }} @endif
            </p>
        </div>
        @if ($canEdit)
            <div class="flex gap-3 text-sm font-semibold">
                <a href="{{ route('teams.bewerken', $team) }}" class="text-roparun hover:text-navy">Gegevens bewerken</a>
                <a href="{{ route('teams.inhoud', $team) }}" class="text-roparun hover:text-navy">Events, verhalen en meer</a>
            </div>
        @endif
    </header>

    {{-- Captain: groot, direct onder de kop. Contactgegevens alleen voor regie en redactie. --}}
    @unless ($isReporter)
        <section aria-label="Team Captain" class="flex flex-wrap items-center gap-5 rounded-md bg-navy p-5 text-white">
            @if ($team->captain_photo_path)
                <img src="{{ Storage::url($team->captain_photo_path) }}" alt="" class="h-24 w-24 rounded-full object-cover">
            @else
                <div class="flex h-24 w-24 items-center justify-center rounded-full bg-roparun text-3xl font-bold">{{ mb_substr($team->captain_name ?: '?', 0, 1) }}</div>
            @endif
            <div class="min-w-0 flex-1">
                <div class="text-sm font-semibold uppercase tracking-wide opacity-80">Team Captain</div>
                <div class="text-2xl font-bold">{{ $team->captain_name ?: 'Nog niet ingevuld' }}</div>
                <div class="mt-2 flex flex-wrap gap-x-6 gap-y-1 text-lg">
                    @if ($team->captain_phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $team->captain_phone) }}" class="font-semibold underline">{{ $team->captain_phone }}</a>@endif
                    @if ($team->captain_email)<a href="mailto:{{ $team->captain_email }}" class="underline">{{ $team->captain_email }}</a>@endif
                </div>
            </div>
        </section>
    @endunless

    {{-- Jaarkeuze voor events en uitgelicht event --}}
    @unless ($isReporter)
        <div class="flex items-center gap-3">
            <label for="jaar" class="font-semibold">Jaar</label>
            <select id="jaar" wire:model.live="year" class="rounded border border-line bg-white px-3 py-2">
                @foreach ($years as $y)<option value="{{ $y }}">{{ $y }}</option>@endforeach
            </select>
        </div>

        @if ($highlight)
            <section aria-label="Grootste event" class="rounded-md border-2 border-pennant bg-white p-5">
                <span class="rounded bg-pennant px-2 py-0.5 text-xs font-bold uppercase tracking-wide text-white">Grootste event {{ $year }}</span>
                <h2 class="heading-roparun mt-2 text-2xl">{{ $highlight->title }}</h2>
                <p class="text-muted">{{ $highlight->starts_at->translatedFormat('l j F Y') }}@if ($highlight->location) · {{ $highlight->location }}@endif
                    @if ($highlight->amount_cents !== null) · opbrengst <span class="font-semibold text-navy">{{ Money::format($highlight->amount_cents) }}</span>@endif</p>
                @if ($highlight->description)<p class="mt-2">{{ $highlight->description }}</p>@endif
            </section>
        @endif

        <section class="rounded-md border border-line bg-white p-5">
            <h2 class="heading-roparun text-xl">Events in {{ $year }}</h2>
            <ol class="mt-3 divide-y divide-line">
                @forelse ($events as $event)
                    <li wire:key="event-{{ $event->id }}" class="flex flex-wrap items-baseline gap-x-4 py-2">
                        <span class="w-36 shrink-0 text-sm font-semibold text-navy">{{ $event->starts_at->translatedFormat('D j M, H:i') }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="font-semibold">{{ $event->title }}</span>
                            @if ($event->is_highlight)<span class="ml-1 rounded bg-pennant px-1.5 text-xs font-bold uppercase text-white">Uitgelicht</span>@endif
                            @if ($event->location)<span class="text-muted"> · {{ $event->location }}</span>@endif
                        </span>
                        @if ($event->amount_cents !== null)<span class="font-semibold">{{ Money::format($event->amount_cents) }}</span>@endif
                    </li>
                @empty
                    <li class="py-2 text-muted">Geen events ingevuld voor {{ $year }}.</li>
                @endforelse
            </ol>
        </section>
    @endunless

    {{-- Doorkomsten en cheque-uitreiking --}}
    <section class="grid gap-4 md:grid-cols-2">
        <div class="rounded-md border border-line bg-white p-5">
            <h2 class="heading-roparun text-xl">Doorkomsten</h2>
            <ul class="mt-3 space-y-2">
                @forelse ($passages as $p)
                    <li wire:key="passage-{{ $p->id }}">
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
        </div>
        @unless ($isReporter)
            <div class="rounded-md border border-line bg-white p-5">
                <h2 class="heading-roparun text-xl">Cheque-uitreiking</h2>
                <ul class="mt-3 space-y-2">
                    @forelse ($handovers as $h)
                        <li wire:key="cheque-{{ $h->id }}">
                            <div class="font-semibold">{{ $h->scheduled_at->translatedFormat('D j M, H:i') }}@if ($h->location) · {{ $h->location }}@endif</div>
                            <div class="text-sm text-muted">
                                Bedrag {{ Money::format($h->amount_cents) }}
                                @if ($h->handed_over_at) · <span class="font-semibold text-navy">Uitgereikt {{ $h->handed_over_at->format('H:i') }}</span>@endif
                                @if ($h->note) · {{ $h->note }}@endif
                            </div>
                        </li>
                    @empty
                        <li class="text-muted">Nog geen uitreiking gepland.</li>
                    @endforelse
                </ul>
            </div>
        @endunless
    </section>

    @unless ($isReporter)
        {{-- Opbrengsten per jaar --}}
        <section class="rounded-md border border-line bg-white p-5">
            <div class="flex items-baseline justify-between">
                <h2 class="heading-roparun text-xl">Opbrengsten per jaar</h2>
                <div class="text-sm text-muted">Totaal <span class="text-lg font-bold text-navy">{{ Money::format($team->totalRaisedCents()) }}</span></div>
            </div>
            <div class="mt-3 space-y-2">
                @forelse ($results as $r)
                    <div wire:key="result-{{ $r->id }}" class="flex items-center gap-3">
                        <span class="w-12 text-sm font-semibold">{{ $r->year }}</span>
                        <div class="h-5 flex-1 rounded bg-surface"><div class="h-5 rounded bg-roparun" style="width: {{ max(2, round($r->amount_cents / $maxResult * 100)) }}%"></div></div>
                        <span class="w-24 text-right font-semibold">{{ Money::format($r->amount_cents) }}</span>
                    </div>
                @empty
                    <p class="text-muted">Nog geen opbrengsten ingevuld.</p>
                @endforelse
            </div>
        </section>

        {{-- Bijzondere verhalen --}}
        @if ($stories->isNotEmpty())
            <section>
                <h2 class="heading-roparun text-xl">Bijzondere verhalen</h2>
                <div class="mt-3 grid gap-3 md:grid-cols-2">
                    @foreach ($stories as $story)
                        <article wire:key="story-{{ $story->id }}" class="rounded-md border border-line bg-white p-4">
                            @if ($story->label)<span class="rounded bg-roparun px-2 py-0.5 text-xs font-bold uppercase text-white">{{ $story->label }}</span>@endif
                            <h3 class="mt-1 text-lg font-bold">{{ $story->title }}</h3>
                            <div class="text-sm font-semibold text-muted">{{ $story->member_name }}</div>
                            <p class="mt-2 whitespace-pre-line">{{ $story->body }}</p>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Historie van het team --}}
        @if ($history->isNotEmpty())
            <section class="rounded-md border border-line bg-white p-5">
                <h2 class="heading-roparun text-xl">Historie van het team</h2>
                <ol class="mt-3 space-y-3 border-l-2 border-roparun pl-4">
                    @foreach ($history as $h)
                        <li wire:key="history-{{ $h->id }}">
                            <div class="text-sm font-bold text-roparun">{{ $h->year }}</div>
                            <div class="font-semibold">{{ $h->title }}</div>
                            @if ($h->body)<p class="text-muted">{{ $h->body }}</p>@endif
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif

        {{-- Algemene info --}}
        <section class="rounded-md border border-line bg-white p-5">
            <h2 class="heading-roparun text-xl">Algemene info</h2>
            @if ($team->description)<p class="mt-2 whitespace-pre-line">{{ $team->description }}</p>@endif
            @if ($team->website)<p class="mt-2"><a href="{{ $team->website }}" target="_blank" rel="noopener" class="font-semibold text-roparun underline">{{ $team->website }}</a></p>@endif
            @if ($team->notes)<p class="mt-3 rounded bg-surface p-3 text-sm"><span class="font-semibold">Notitie voor de redactie:</span> {{ $team->notes }}</p>@endif
            @unless ($team->description || $team->website || $team->notes)<p class="mt-2 text-muted">Nog geen algemene info ingevuld.</p>@endunless
        </section>
    @endunless
</div>
