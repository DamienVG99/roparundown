@php use App\Livewire\Beheer\Duration; @endphp
<div class="mx-auto grid max-w-6xl gap-6 lg:grid-cols-[16rem_1fr]">
    <aside>
        <h1 class="heading-roparun text-3xl">Uursjablonen</h1>
        <div class="mt-4 overflow-hidden rounded-md border border-line bg-white">
            @foreach ($templates as $t)
                <button wire:key="tpl-{{ $t->id }}" wire:click="select({{ $t->id }})"
                    @class(['block w-full border-b border-line px-4 py-3 text-left last:border-0', 'bg-roparun/10 font-semibold' => $t->id === $templateId])>
                    {{ $t->name }}
                    <span class="block text-xs font-normal text-muted">{{ $t->slots_count }} regels @if ($t->is_default) · standaard @endif</span>
                </button>
            @endforeach
        </div>
        <button wire:click="createTemplate" class="mt-3 w-full rounded bg-roparun px-4 py-2 font-semibold text-white hover:bg-roparun-dark">Nieuw sjabloon</button>
    </aside>

    <section>
        @if (! $template)
            <p class="rounded-md bg-white p-6 text-muted">Maak een sjabloon aan om te beginnen. Het standaardsjabloon wordt elk uur automatisch in de rundown gezet.</p>
        @else
            <form wire:submit="saveTemplate" class="flex flex-wrap items-end gap-3 rounded-md border border-line bg-white p-4">
                <label class="min-w-48 flex-1 text-sm font-semibold">Naam
                    <input wire:model="templateName" class="mt-1 w-full rounded border border-line px-3 py-2 font-normal">
                    @error('templateName')<span class="font-normal text-live">{{ $message }}</span>@enderror
                </label>
                <label class="min-w-48 flex-[2] text-sm font-semibold">Toelichting
                    <input wire:model="templateDescription" class="mt-1 w-full rounded border border-line px-3 py-2 font-normal">
                </label>
                <button class="rounded bg-navy px-4 py-2 font-semibold text-white">Opslaan</button>
            </form>

            <div class="mt-3 flex flex-wrap items-center gap-3 text-sm">
                @if ($template->is_default)
                    <span class="rounded bg-roparun px-2 py-1 font-semibold text-white">Standaardsjabloon: wordt elk uur uitgerold</span>
                @else
                    <button wire:click="makeDefault" class="font-semibold text-roparun hover:text-navy">Maak standaard</button>
                    <button wire:click="deleteTemplate" wire:confirm="Dit sjabloon verwijderen?" class="text-muted hover:text-live">Verwijderen</button>
                @endif
                <button wire:click="duplicate" class="text-muted hover:text-navy">Dupliceren</button>
                <span class="ml-auto text-muted">Totaal {{ Duration::format($total) }} van 60:00</span>
            </div>

            @foreach ($warnings as $warning)
                <p class="mt-3 rounded border border-pennant bg-pennant/10 px-4 py-2 text-sm">{{ $warning }}</p>
            @endforeach
            <p class="mt-3 text-sm text-muted">Wijzigingen gelden voor uren die nog worden aangemaakt; uren die al in de rundown staan blijven zoals ze zijn.</p>

            <ol class="mt-3 overflow-hidden rounded-md border border-line bg-white">
                @php $elapsed = 0; @endphp
                @forelse ($slots as $slot)
                    <li wire:key="slot-{{ $slot->id }}" class="border-b border-line px-4 py-3 last:border-0">
                        @if ($editingSlotId === $slot->id)
                            <form wire:submit="saveSlot" class="flex flex-wrap items-end gap-3">
                                <label class="min-w-40 flex-1 text-sm font-semibold">Titel
                                    <input wire:model="slotTitle" class="mt-1 w-full rounded border border-line px-3 py-2 font-normal">
                                    @error('slotTitle')<span class="font-normal text-live">{{ $message }}</span>@enderror
                                </label>
                                <label class="w-28 text-sm font-semibold">Duur (mm:ss)
                                    <input wire:model="slotDuration" class="mt-1 w-full rounded border border-line px-3 py-2 font-normal">
                                    @error('slotDuration')<span class="font-normal text-live">{{ $message }}</span>@enderror
                                </label>
                                @if ($slot->type->isNews())
                                    <label class="w-32 text-sm font-semibold">Nieuws om :minuut
                                        <input wire:model="slotAnchor" type="number" min="0" max="59" class="mt-1 w-full rounded border border-line px-3 py-2 font-normal">
                                        @error('slotAnchor')<span class="font-normal text-live">{{ $message }}</span>@enderror
                                    </label>
                                @endif
                                <button class="rounded bg-navy px-4 py-2 font-semibold text-white">Opslaan</button>
                                <button type="button" wire:click="cancelSlot" class="px-2 py-2 text-muted">Annuleren</button>
                            </form>
                        @else
                            <div class="flex items-center gap-3">
                                <span class="w-12 text-sm tabular-nums text-muted">:{{ str_pad((string) intdiv($elapsed, 60), 2, '0', STR_PAD_LEFT) }}</span>
                                <span @class([
                                    'h-8 w-1.5 rounded',
                                    'bg-navy' => $slot->type->colorToken() === 'navy',
                                    'bg-flex' => $slot->type->colorToken() === 'flex',
                                ])></span>
                                <div class="min-w-0 flex-1">
                                    <div class="font-semibold">{{ $slot->title ?? $slot->type->label() }}</div>
                                    <div class="text-sm text-muted">
                                        {{ $slot->type->label() }} · {{ Duration::format($slot->duration_seconds) }}
                                        @if ($slot->anchor_minute !== null) · nieuws rond :{{ str_pad((string) $slot->anchor_minute, 2, '0', STR_PAD_LEFT) }} (± {{ intdiv(App\Rundown\RundownGenerator::NEWS_WINDOW_SECONDS, 60) }} min) @endif
                                    </div>
                                </div>
                                <button wire:click="move({{ $slot->id }}, -1)" @disabled($loop->first) class="px-2 text-muted hover:text-navy disabled:opacity-30" aria-label="Omhoog">↑</button>
                                <button wire:click="move({{ $slot->id }}, 1)" @disabled($loop->last) class="px-2 text-muted hover:text-navy disabled:opacity-30" aria-label="Omlaag">↓</button>
                                <button wire:click="editSlot({{ $slot->id }})" class="text-sm font-semibold text-roparun hover:text-navy">Bewerken</button>
                                <button wire:click="deleteSlot({{ $slot->id }})" class="text-sm text-muted hover:text-live">Verwijderen</button>
                            </div>
                        @endif
                    </li>
                    @php $elapsed += $slot->duration_seconds; @endphp
                @empty
                    <li class="p-6 text-muted">Dit sjabloon is nog leeg.</li>
                @endforelse
            </ol>

            <form wire:submit="addSlot" class="mt-4 flex flex-wrap items-end gap-3 rounded-md border border-line bg-white p-4">
                <label class="min-w-48 text-sm font-semibold">Toevoegen
                    <select wire:model.live="newSlot" class="mt-1 w-full rounded border border-line px-3 py-2 font-normal">
                        <option value="flex">Vrij blok</option>
                        @foreach ($fixedItems as $fixed)<option value="{{ $fixed->id }}">{{ $fixed->name }} ({{ Duration::format($fixed->default_duration_seconds) }})</option>@endforeach
                    </select>
                </label>
                @if ($newSlot === 'flex')
                    <label class="min-w-40 text-sm font-semibold">Titel
                        <input wire:model="newTitle" placeholder="Vrij blok" class="mt-1 w-full rounded border border-line px-3 py-2 font-normal">
                    </label>
                @endif
                <label class="w-32 text-sm font-semibold">Duur (mm:ss)
                    <input wire:model="newDuration" placeholder="standaard" class="mt-1 w-full rounded border border-line px-3 py-2 font-normal">
                    @error('newDuration')<span class="font-normal text-live">{{ $message }}</span>@enderror
                </label>
                <button class="rounded bg-roparun px-4 py-2 font-semibold text-white hover:bg-roparun-dark">Toevoegen aan het eind</button>
            </form>
        @endif
    </section>
</div>
