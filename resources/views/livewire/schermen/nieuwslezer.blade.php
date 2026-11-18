{{-- Nieuwslezers-dashboard: verwachte tijd, venster, lengte invoeren, klaarmelden. --}}
<div wire:poll.15s class="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-6">
    @php
        $fmt = fn (int $s) => intdiv(abs($s), 60).':'.str_pad((string) (abs($s) % 60), 2, '0', STR_PAD_LEFT);
    @endphp

    <h1 class="heading-roparun text-5xl">Komende bulletins</h1>

    @forelse ($bulletins as $entry)
        @php
            $item = $entry->item;
            $isLive = $item->type === \App\Enums\ItemType::NewsRr;
            $editable = $isLive && $item->status === \App\Enums\ItemStatus::Planned;
            $window = $item->anchor_window_seconds ?? 0;
            $anchor = $item->anchor_at;
        @endphp
        <section wire:key="bulletin-{{ $item->id }}" class="rounded-md bg-night-card p-8">
            <div class="flex flex-wrap items-baseline gap-4">
                <h2 class="heading-roparun text-4xl">{{ $item->title }}</h2>
                @if ($item->status === \App\Enums\ItemStatus::Live)
                    <span class="heading-roparun rounded bg-live px-3 py-1 text-xl">Nu live</span>
                @endif
                @unless ($isLive)
                    <span class="text-xl text-white/60">opgenomen · de studio start het bestand</span>
                @endunless
            </div>

            <div class="mt-4 flex flex-wrap items-end gap-x-10 gap-y-2">
                <div>
                    <p class="text-lg uppercase tracking-wide text-white/60">Verwacht om</p>
                    <p class="font-display text-7xl font-bold tabular-nums">{{ $entry->expectedStart->format('H:i') }}</p>
                </div>
                @if ($anchor)
                    <div class="text-2xl text-white/80">
                        <p>Richttijd {{ $anchor->format('H:i') }}</p>
                        <p>
                            Venster {{ $anchor->subSeconds($window)->format('H:i') }}–{{ $anchor->addSeconds($window)->format('H:i') }}
                            @if ($entry->withinAnchorWindow() === false) <span class="text-pennant">· valt er nu buiten</span> @endif
                        </p>
                    </div>
                @endif
            </div>

            @if ($isLive)
                <div class="mt-6">
                    <p class="text-lg uppercase tracking-wide text-white/60">
                        Verwachte lengte:
                        <span class="text-2xl font-semibold normal-case text-white">
                            {{ $item->reader_duration_seconds ? $fmt($item->reader_duration_seconds).' min' : 'nog niet ingevuld (standaard '.$fmt($item->planned_duration_seconds).')' }}
                        </span>
                    </p>

                    @if ($editable)
                        <div class="mt-3 flex flex-wrap items-center gap-3">
                            @foreach ([2, 3, 5] as $min)
                                <button type="button" wire:click="setDuration({{ $item->id }}, {{ $min * 60 }})"
                                        @class([
                                            'rounded-md px-8 py-4 text-3xl font-bold',
                                            'bg-roparun text-white' => $item->reader_duration_seconds === $min * 60,
                                            'bg-white/10 text-white hover:bg-white/20' => $item->reader_duration_seconds !== $min * 60,
                                        ])>{{ $min }} min</button>
                            @endforeach
                            <form wire:submit="setCustomDuration({{ $item->id }})" class="flex items-center gap-2">
                                <input type="text" inputmode="decimal" wire:model="minutes.{{ $item->id }}" placeholder="anders, min"
                                       class="w-40 rounded-md border border-white/30 bg-night px-4 py-4 text-2xl text-white placeholder:text-white/40">
                                <button class="rounded-md bg-white/10 px-5 py-4 text-2xl font-semibold hover:bg-white/20">OK</button>
                            </form>
                        </div>

                        <button type="button" wire:click="ready({{ $item->id }})"
                                @class([
                                    'mt-6 w-full rounded-md px-8 py-6 text-4xl font-bold',
                                    'bg-live text-white' => ! $item->reader_ready_at,
                                    'border-4 border-roparun bg-night text-white' => $item->reader_ready_at,
                                ])>
                            {{ $item->reader_ready_at ? 'Je staat klaar sinds '.$item->reader_ready_at->format('H:i').' (tik om te annuleren)' : 'Ik sta klaar in de studio' }}
                        </button>
                    @endif
                </div>
            @endif
        </section>
    @empty
        <p class="rounded-md bg-night-card p-8 text-3xl text-white/60">Er zijn geen bulletins meer gepland.</p>
    @endforelse
</div>
