<div class="mx-auto grid max-w-6xl gap-6 lg:grid-cols-[1fr_22rem]">
    <section>
        <h1 class="heading-roparun text-3xl">Vaste items</h1>
        <p class="mt-1 text-muted">Items die elk uur terugkomen, zoals jingles, verkeer en het nieuws. Je zet ze in een uursjabloon.</p>

        <div class="mt-4 overflow-hidden rounded-md border border-line bg-white">
            @forelse ($items as $item)
                <div wire:key="item-{{ $item->id }}" @class(['flex items-center gap-3 border-b border-line px-4 py-3 last:border-0', 'opacity-60' => ! $item->active])>
                    <span class="h-8 w-1.5 rounded bg-navy"></span>
                    <div class="min-w-0 flex-1">
                        <div class="font-semibold">{{ $item->name }}</div>
                        <div class="text-sm text-muted">
                            {{ $item->type->label() }} · {{ App\Livewire\Beheer\Duration::format($item->default_duration_seconds) }} min
                            · in {{ $item->template_slots_count }} sjabloonregel(s)
                            @unless ($item->active) · inactief @endunless
                        </div>
                        @if ($item->description)<div class="truncate text-sm text-muted">{{ $item->description }}</div>@endif
                    </div>
                    <button wire:click="edit({{ $item->id }})" class="text-sm font-semibold text-roparun hover:text-navy">Bewerken</button>
                    <button wire:click="toggleActive({{ $item->id }})" class="text-sm text-muted hover:text-navy">{{ $item->active ? 'Deactiveren' : 'Activeren' }}</button>
                    <button wire:click="delete({{ $item->id }})" wire:confirm="'{{ $item->name }}' verwijderen? Bestaande sjablonen houden hun regel." class="text-sm text-muted hover:text-live">Verwijderen</button>
                </div>
            @empty
                <p class="p-6 text-muted">Nog geen vaste items.</p>
            @endforelse
        </div>
    </section>

    <aside>
        <form wire:submit="save" class="space-y-3 rounded-md border border-line bg-white p-4">
            <h2 class="heading-roparun text-xl">{{ $editingId ? 'Item bewerken' : 'Nieuw vast item' }}</h2>

            <label class="block text-sm font-semibold">Naam
                <input wire:model="name" type="text" class="mt-1 w-full rounded border border-line px-3 py-2 font-normal">
                @error('name')<span class="text-sm font-normal text-live">{{ $message }}</span>@enderror
            </label>

            <label class="block text-sm font-semibold">Soort
                <select wire:model="type" class="mt-1 w-full rounded border border-line px-3 py-2 font-normal">
                    @foreach ($types as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach
                </select>
            </label>

            <label class="block text-sm font-semibold">Standaardduur (mm:ss)
                <input wire:model="duration" type="text" inputmode="numeric" placeholder="2:00" class="mt-1 w-full rounded border border-line px-3 py-2 font-normal">
                @error('duration')<span class="text-sm font-normal text-live">{{ $message }}</span>@enderror
            </label>

            <label class="block text-sm font-semibold">Toelichting
                <textarea wire:model="description" rows="2" class="mt-1 w-full rounded border border-line px-3 py-2 font-normal"></textarea>
            </label>

            <label class="flex items-center gap-2 text-sm"><input wire:model="active" type="checkbox"> Actief (kiesbaar in sjablonen)</label>

            <div class="flex gap-2">
                <button class="rounded bg-live px-4 py-2 font-semibold text-white hover:opacity-90">Opslaan</button>
                @if ($editingId)<button type="button" wire:click="cancel" class="rounded px-4 py-2 text-muted hover:text-navy">Annuleren</button>@endif
            </div>
        </form>
    </aside>
</div>
