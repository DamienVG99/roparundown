@php
    use App\Livewire\Teamatlas\Money;
    $input = 'mt-1 w-full rounded border border-line px-3 py-2 font-normal';
@endphp
<div class="mx-auto max-w-6xl">
    <a href="{{ route('teams.show', $team) }}" class="text-sm font-semibold text-roparun hover:text-navy">← {{ $team->name }}</a>
    <h1 class="heading-roparun mt-2 text-3xl">{{ $team->name }}: inhoud</h1>

    <div class="mt-4 flex flex-wrap gap-2">
        @foreach ($sections as $key => $s)
            <button wire:key="tab-{{ $key }}" wire:click="select('{{ $key }}')"
                    @class([
                        'rounded-full border px-4 py-1.5 text-sm font-semibold',
                        'border-navy bg-navy text-white' => $section === $key,
                        'border-line bg-white' => $section !== $key,
                    ])>{{ $s['label'] }}</button>
        @endforeach
    </div>

    <div class="mt-4 grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="overflow-hidden rounded-md border border-line bg-white">
            @forelse ($rows as $row)
                <div wire:key="row-{{ $section }}-{{ $row->id }}" class="flex items-center gap-3 border-b border-line px-4 py-3 last:border-0">
                    <div class="min-w-0 flex-1">
                        <div class="font-semibold">{{ $row->{$config['title']} ?: '(zonder naam)' }}
                            @if ($row->is_highlight ?? false)<span class="ml-1 rounded bg-pennant px-1.5 text-xs font-bold uppercase text-white">Uitgelicht</span>@endif
                        </div>
                        <div class="truncate text-sm text-muted">
                            @foreach ($config['fields'] as $name => [$label, $type])
                                @continue($name === $config['title'] || $type === 'checkbox' || $type === 'textarea' || blank($row->{$name}))
                                {{ $label }}:
                                {{ match ($type) {
                                    'money' => Money::format($row->{$name}),
                                    'datetime' => $row->{$name}->translatedFormat('j M Y H:i'),
                                    default => $row->{$name},
                                } }} ·
                            @endforeach
                        </div>
                    </div>
                    <button wire:click="edit({{ $row->id }})" class="text-sm font-semibold text-roparun hover:text-navy">Bewerken</button>
                    <button wire:click="delete({{ $row->id }})" wire:confirm="Deze regel verwijderen?" class="text-sm text-muted hover:text-live">Verwijderen</button>
                </div>
            @empty
                <p class="p-6 text-muted">Nog niets ingevuld bij {{ mb_strtolower($config['label']) }}.</p>
            @endforelse
        </div>

        <aside>
            <form wire:submit="save" class="space-y-3 rounded-md border border-line bg-white p-4">
                <h2 class="heading-roparun text-xl">{{ $editingId ? 'Bewerken' : 'Toevoegen' }}: {{ mb_strtolower($config['label']) }}</h2>
                @foreach ($config['fields'] as $name => [$label, $type])
                    <label wire:key="field-{{ $section }}-{{ $name }}" class="block text-sm font-semibold">
                        @if ($type === 'checkbox')
                            <span class="flex items-start gap-2 font-normal"><input wire:model="form.{{ $name }}" type="checkbox" class="mt-1"> {{ $label }}</span>
                        @else
                            {{ $label }}
                            @if ($type === 'textarea')
                                <textarea wire:model="form.{{ $name }}" rows="4" class="{{ $input }}"></textarea>
                            @else
                                <input wire:model="form.{{ $name }}" type="{{ ['datetime' => 'datetime-local', 'number' => 'number', 'money' => 'text'][$type] ?? 'text' }}" @if ($type === 'money') inputmode="decimal" @endif class="{{ $input }}">
                            @endif
                        @endif
                        @error("form.$name")<span class="text-sm font-normal text-live">{{ $message }}</span>@enderror
                    </label>
                @endforeach
                <div class="flex gap-2">
                    <button class="rounded bg-live px-4 py-2 font-semibold text-white hover:opacity-90">Opslaan</button>
                    @if ($editingId)<button type="button" wire:click="resetForm" class="rounded px-4 py-2 text-muted hover:text-navy">Annuleren</button>@endif
                </div>
            </form>
        </aside>
    </div>
</div>
