<div class="space-y-4">
    <section class="rounded-md bg-white p-4 shadow-sm">
        <h2 class="heading-roparun text-xl text-navy">Aan de lijn</h2>
        <p class="text-sm text-muted">Luci Live toont niet wie er belt: kies zelf de verslaggever.</p>

        <ul class="mt-3 space-y-3">
            @forelse ($this->waiting as $caller)
                <li wire:key="waiting-{{ $caller->id }}" class="rounded border border-line p-3">
                    <p class="font-semibold">
                        @if ($caller->line) <span class="mr-1 rounded bg-roparun px-1.5 py-0.5 text-xs text-white">lijn {{ $caller->line }}</span> @endif
                        {{ $caller->reporter?->name ?? 'Onbekend' }}
                    </p>
                    <p class="text-sm text-muted">{{ collect([$caller->location, $caller->topic])->filter()->implode(' · ') }}</p>
                    @if ($caller->dj_note) <p class="mt-1 text-sm">📝 {{ $caller->dj_note }}</p> @endif

                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <select wire:model="target.{{ $caller->id }}" class="min-w-0 flex-1 rounded border border-line px-2 py-1.5 text-sm">
                            @forelse ($this->flexBlocks as $block)
                                <option value="{{ $block->item->id }}">Vrij blok {{ $block->expectedStart->format('H:i') }} ({{ intdiv($block->durationSeconds, 60) }} min)</option>
                            @empty
                                <option value="">Geen vrij blok beschikbaar</option>
                            @endforelse
                        </select>
                        <button wire:click="place({{ $caller->id }})" class="rounded bg-roparun px-3 py-1.5 text-sm font-semibold text-white hover:opacity-90">Zet in rundown</button>
                        <button wire:click="remove({{ $caller->id }})" wire:confirm="Inbeller verwijderen?" class="text-sm font-semibold text-muted hover:text-live">Weg</button>
                    </div>
                    @error("target.$caller->id") <p class="mt-1 text-sm text-live">{{ $message }}</p> @enderror
                </li>
            @empty
                <li class="text-sm text-muted">Niemand aan de lijn.</li>
            @endforelse
        </ul>
    </section>

    <section class="rounded-md bg-white p-4 shadow-sm">
        <h3 class="heading-roparun text-lg text-navy">Nieuwe inbeller</h3>
        <form wire:submit="add" class="mt-2 space-y-2">
            <label class="block text-sm font-semibold">Verslaggever
                <select wire:model="reporterId" class="mt-1 w-full rounded border border-line px-2 py-1.5 font-normal">
                    <option value="">Kies…</option>
                    @foreach ($this->reporters as $reporter)
                        <option value="{{ $reporter->id }}">{{ $reporter->name }}{{ $reporter->team ? ' ('.$reporter->team.')' : '' }}</option>
                    @endforeach
                </select>
                @error('reporterId') <span class="text-live">{{ $message }}</span> @enderror
            </label>
            <div class="grid grid-cols-[5rem_1fr] gap-2">
                <label class="text-sm font-semibold">Lijn
                    <input wire:model="line" class="mt-1 w-full rounded border border-line px-2 py-1.5 font-normal">
                </label>
                <label class="text-sm font-semibold">Locatie
                    <input wire:model="location" class="mt-1 w-full rounded border border-line px-2 py-1.5 font-normal">
                </label>
            </div>
            <label class="block text-sm font-semibold">Onderwerp
                <input wire:model="topic" class="mt-1 w-full rounded border border-line px-2 py-1.5 font-normal">
            </label>
            <label class="block text-sm font-semibold">Notitie voor DJ
                <textarea wire:model="djNote" rows="2" class="mt-1 w-full rounded border border-line px-2 py-1.5 font-normal"></textarea>
            </label>
            <button class="w-full rounded bg-roparun px-3 py-2 text-sm font-semibold text-white hover:opacity-90">Voeg toe aan de lijn</button>
        </form>
    </section>

    @if ($this->scheduled->isNotEmpty())
        <section class="rounded-md bg-white p-4 shadow-sm">
            <h3 class="heading-roparun text-lg text-navy">Ingepland</h3>
            <ul class="mt-2 space-y-2 text-sm">
                @foreach ($this->scheduled as $caller)
                    <li wire:key="scheduled-{{ $caller->id }}" class="rounded border border-line p-2">
                        <span class="font-semibold">{{ $caller->reporter?->name ?? 'Onbekend' }}</span>
                        <span class="text-muted">{{ $caller->status->value === 'on_air' ? '· nu live' : '· in de rundown' }}</span>
                        <div x-data="{ note: @js($caller->rundownItem?->note ?? $caller->dj_note ?? '') }" class="mt-1 flex gap-2">
                            <input x-model="note" placeholder="Notitie voor DJ" class="min-w-0 flex-1 rounded border border-line px-2 py-1">
                            <button @click="$wire.saveNote({{ $caller->id }}, note)" class="rounded border border-line px-2 py-1 font-semibold text-roparun">Bewaar</button>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
