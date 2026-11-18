@php
    $fmt = fn (int $s) => intdiv(abs($s), 60).':'.str_pad((string) (abs($s) % 60), 2, '0', STR_PAD_LEFT);
    $live = $this->live;
    $nextNews = $this->nextNews;
@endphp
<div wire:poll.20s="refresh" class="grid gap-6 xl:grid-cols-[1fr_24rem]">
    <div class="space-y-6">
        {{-- Kop: wat is er nu live en hoeveel speelruimte is er tot het volgende nieuws --}}
        <section class="rounded-md bg-night p-5 text-white" aria-label="Stand van zaken">
            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-white/60">Nu live</p>
                    @if ($live)
                        @php $elapsed = (int) $live->expectedStart->diffInSeconds(now()); $target = $live->item->effectiveDurationSeconds(); @endphp
                        <p class="heading-roparun mt-1 text-2xl"><span class="mr-2 inline-block size-3 rounded-full bg-live align-middle"></span>{{ $live->item->title }}</p>
                        <p class="mt-1 text-sm text-white/80">
                            Loopt {{ $fmt($elapsed) }} · richttijd {{ $fmt($target) }}
                            @if ($elapsed > $target) <span class="text-pennant">({{ $fmt($elapsed - $target) }} uitgelopen, mag)</span> @endif
                        </p>
                    @else
                        <p class="mt-1 text-lg text-white/70">Er staat niets live.</p>
                    @endif
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-white/60">Hierna</p>
                    @if ($this->next)
                        <p class="heading-roparun mt-1 text-2xl">{{ $this->next->item->title }}</p>
                        <p class="mt-1 text-sm text-white/80">verwacht {{ $this->next->expectedStart->format('H:i') }}</p>
                    @else
                        <p class="mt-1 text-lg text-white/70">Niets gepland.</p>
                    @endif
                </div>
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-white/60">Volgend nieuws</p>
                    @if ($nextNews)
                        <p class="heading-roparun mt-1 text-2xl">{{ $nextNews->item->title }} · {{ $nextNews->expectedStart->format('H:i') }}</p>
                        <p class="mt-1 text-sm">
                            @if (($nextNews->slackSeconds ?? 0) >= 0)
                                <span class="text-white/80">Speelruimte: nog {{ $fmt($nextNews->slackSeconds ?? 0) }} voordat het nieuws te laat is</span>
                            @else
                                <span class="font-semibold text-pennant">{{ $fmt($nextNews->slackSeconds) }} buiten het venster: kort een vrij blok in</span>
                            @endif
                        </p>
                    @else
                        <p class="mt-1 text-lg text-white/70">Geen nieuws in beeld.</p>
                    @endif
                </div>
            </div>
        </section>

        {{-- Uren --}}
        @forelse ($this->hours as $hourId => $entries)
            @php $hourStart = $entries->first()->item->hour->starts_at; @endphp
            <section wire:key="hour-{{ $hourId }}">
                <h2 class="heading-roparun mb-2 text-xl text-navy">{{ $hourStart->format('H:i') }} uur</h2>
                <ul class="space-y-2" data-hour="{{ $hourId }}" x-data x-init="regieSortable($el, $wire)">
                    @foreach ($entries as $entry)
                        @php
                            $item = $entry->item;
                            $isLive = $item->status->value === 'live';
                            $isDone = $item->status->value === 'done';
                            $movable = $item->status->value === 'planned' && $item->anchor_at === null;
                            $token = $item->type->colorToken();
                            $border = ['navy' => 'border-navy', 'flex' => 'border-flex', 'roparun' => 'border-roparun', 'pennant' => 'border-pennant'][$token];
                        @endphp
                        <li wire:key="item-{{ $item->id }}"
                            data-id="{{ $item->id }}" data-status="{{ $item->status->value }}"
                            data-movable="{{ $movable ? 1 : 0 }}"
                            @class([
                                'rounded-md border-l-8 bg-white p-3 shadow-sm',
                                $border,
                                'ring-2 ring-live' => $isLive,
                                'opacity-60' => $isDone,
                            ])>
                            <div class="flex flex-wrap items-center gap-3">
                                <span class="drag-handle w-5 select-none text-center text-xl {{ $movable ? 'cursor-grab text-muted' : 'invisible' }}" title="Sleep om te verplaatsen">⋮⋮</span>
                                <div class="w-16 text-sm tabular-nums">
                                    <div class="font-semibold">{{ $entry->expectedStart->format('H:i') }}</div>
                                    <div class="text-muted">{{ $fmt($entry->durationSeconds) }}</div>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-muted">
                                        {{ $item->type->label() }}
                                        @if ($isLive) · <span class="text-live">nu live</span> @endif
                                        @if ($isDone) · gedaan @endif
                                        @if ($item->anchor_at && $entry->withinAnchorWindow() === false) · <span class="text-pennant">buiten venster ({{ $fmt($entry->anchorDeviationSeconds()) }} {{ $entry->anchorDeviationSeconds() > 0 ? 'te laat' : 'te vroeg' }})</span> @endif
                                    </p>
                                    <p class="truncate font-semibold">{{ $item->title }}</p>
                                    @if ($item->note)
                                        <p class="mt-0.5 text-sm text-muted">📝 {{ $item->note }}</p>
                                    @endif
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    @if ($item->status->value === 'planned')
                                        <button wire:click="start({{ $item->id }})" class="rounded bg-live px-3 py-1.5 text-sm font-semibold text-white hover:opacity-90">Start</button>
                                        <button wire:click="skip({{ $item->id }})" wire:confirm="Dit item overslaan?" class="rounded border border-line px-3 py-1.5 text-sm font-semibold text-muted hover:text-navy">Sla over</button>
                                    @elseif ($isLive)
                                        <button wire:click="finish({{ $item->id }})" class="rounded bg-navy px-3 py-1.5 text-sm font-semibold text-white hover:opacity-90">Klaar</button>
                                    @endif
                                    @unless ($isDone)
                                        <button wire:click="edit({{ $item->id }})" class="rounded border border-line px-3 py-1.5 text-sm font-semibold text-roparun hover:text-navy">Wijzig</button>
                                    @endunless
                                </div>
                            </div>

                            @if ($editingId === $item->id)
                                <form wire:submit="save" class="mt-3 grid gap-3 border-t border-line pt-3 md:grid-cols-[1fr_8rem]">
                                    <label class="text-sm font-semibold">Titel
                                        <input wire:model="editTitle" class="mt-1 w-full rounded border border-line px-2 py-1.5 font-normal">
                                        @error('editTitle') <span class="text-live">{{ $message }}</span> @enderror
                                    </label>
                                    <label class="text-sm font-semibold">Duur (m:ss)
                                        <input wire:model="editDuration" class="mt-1 w-full rounded border border-line px-2 py-1.5 font-normal" inputmode="numeric">
                                        @error('editDuration') <span class="text-live">{{ $message }}</span> @enderror
                                    </label>
                                    <label class="text-sm font-semibold md:col-span-2">Notitie voor DJ / presentator
                                        <textarea wire:model="editNote" rows="2" class="mt-1 w-full rounded border border-line px-2 py-1.5 font-normal"></textarea>
                                        @error('editNote') <span class="text-live">{{ $message }}</span> @enderror
                                    </label>
                                    <div class="flex gap-2 md:col-span-2">
                                        <button class="rounded bg-roparun px-3 py-1.5 text-sm font-semibold text-white">Bewaar</button>
                                        <button type="button" wire:click="cancelEdit" class="rounded border border-line px-3 py-1.5 text-sm font-semibold text-muted">Annuleer</button>
                                    </div>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @empty
            <p class="rounded-md bg-white p-6 text-muted">Er staan nog geen uren in de rundown. Laat de eindredactie uren uitrollen vanuit het uursjabloon.</p>
        @endforelse
    </div>

    <aside>
        <livewire:regie.callers />
    </aside>
</div>
