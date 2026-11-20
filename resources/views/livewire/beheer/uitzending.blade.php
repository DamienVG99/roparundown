<div class="mx-auto max-w-xl">
    <h1 class="heading-roparun text-3xl">Uitzending</h1>
    <p class="mt-1 text-muted">Stel in van wanneer tot wanneer we uitzenden. Met één klik worden alle uren in die periode klaargezet uit het standaardsjabloon. Uren die al bestaan (en eventueel zijn aangepast) blijven ongemoeid.</p>

    <form wire:submit="save" class="mt-4 space-y-3 rounded-md border border-line bg-white p-4">
        <label class="block">
            <span class="text-sm font-semibold">Begin uitzending</span>
            <input type="datetime-local" wire:model="start" class="mt-1 w-full rounded border border-line px-3 py-2">
            @error('start') <span class="text-sm text-live">{{ $message }}</span> @enderror
        </label>
        <label class="block">
            <span class="text-sm font-semibold">Einde uitzending</span>
            <input type="datetime-local" wire:model="end" class="mt-1 w-full rounded border border-line px-3 py-2">
            @error('end') <span class="text-sm text-live">{{ $message }}</span> @enderror
        </label>

        @if ($hours > 0)
            <p class="text-sm text-muted">Dat zijn {{ $hours }} uur/uren.</p>
        @endif

        <div class="flex flex-wrap gap-3">
            <button type="button" wire:click="generate" class="rounded bg-live px-4 py-2 font-semibold text-white">Alle uren klaarzetten</button>
            <button type="submit" class="rounded border border-line px-4 py-2 font-semibold text-navy">Alleen periode opslaan</button>
        </div>

        @if ($result)
            <p class="text-sm font-semibold text-navy">{{ $result }}</p>
        @endif
    </form>
</div>
