<div class="mx-auto max-w-xl">
    <h1 class="heading-roparun text-3xl">Uitzending</h1>
    <p class="mt-1 text-muted">Een uur in de rundown wordt aangemaakt uit het standaardsjabloon. Voeg hieronder gewoon uren toe, of maak in één keer alle uren van een periode aan. Uren die al bestaan blijven zoals ze zijn.</p>

    <div class="mt-4 rounded-md border border-line bg-white p-4">
        <h2 class="heading-roparun text-lg text-navy">Uren toevoegen</h2>
        <p class="mt-1 text-sm text-muted">Komt direct achter het laatste uur dat al in de rundown staat. Geen data nodig.</p>
        <div class="mt-3 flex flex-wrap gap-3">
            <button type="button" wire:click="addHours(1)" class="rounded bg-live px-4 py-2 font-semibold text-white">+ 1 uur</button>
            <button type="button" wire:click="addHours(6)" class="rounded border border-line px-4 py-2 font-semibold text-navy">+ 6 uur</button>
            <button type="button" wire:click="addHours(12)" class="rounded border border-line px-4 py-2 font-semibold text-navy">+ 12 uur</button>
            <button type="button" wire:click="addHours(24)" class="rounded border border-line px-4 py-2 font-semibold text-navy">+ 24 uur</button>
        </div>
        @if ($result)
            <p class="mt-3 text-sm font-semibold text-navy">{{ $result }}</p>
        @endif
    </div>

    <h2 class="heading-roparun mt-6 text-lg text-navy">Of: alle uren van een periode aanmaken</h2>
    <form wire:submit="save" class="mt-4 space-y-3 rounded-md border border-line bg-white p-4">
        <label class="block">
            <span class="text-sm font-semibold">Eerste uur vanaf</span>
            <input type="datetime-local" wire:model="start" class="mt-1 w-full rounded border border-line px-3 py-2">
            @error('start') <span class="text-sm text-live">{{ $message }}</span> @enderror
        </label>
        <label class="block">
            <span class="text-sm font-semibold">Tot</span>
            <input type="datetime-local" wire:model="end" class="mt-1 w-full rounded border border-line px-3 py-2">
            @error('end') <span class="text-sm text-live">{{ $message }}</span> @enderror
        </label>

        @if ($hours > 0)
            <p class="text-sm text-muted">Dat zijn {{ $hours }} uur/uren.</p>
        @endif

        <div class="flex flex-wrap gap-3">
            <button type="button" wire:click="generate" class="rounded bg-navy px-4 py-2 font-semibold text-white">Uren aanmaken voor deze periode</button>
            <button type="submit" class="rounded border border-line px-4 py-2 font-semibold text-navy">Alleen periode onthouden</button>
        </div>

    </form>
</div>
