@php
    $input = 'mt-1 w-full rounded border border-line px-3 py-2 font-normal';
@endphp
<div class="mx-auto max-w-3xl">
    <a href="{{ $team ? route('teams.show', $team) : route('teams.index') }}" class="text-sm font-semibold text-roparun hover:text-navy">← Terug</a>
    <h1 class="heading-roparun mt-2 text-3xl">{{ $team ? 'Team bewerken' : 'Nieuw team' }}</h1>

    <form wire:submit="save" class="mt-4 space-y-5">
        <section class="space-y-3 rounded-md border border-line bg-white p-4">
            <h2 class="heading-roparun text-xl">Het team</h2>
            <label class="block text-sm font-semibold">Teamnaam
                <input wire:model="name" type="text" class="{{ $input }}">
                @error('name')<span class="text-sm font-normal text-live">{{ $message }}</span>@enderror
            </label>
            <div class="grid gap-3 sm:grid-cols-3">
                <label class="block text-sm font-semibold">Route
                    <select wire:model="routeId" class="{{ $input }}">
                        <option value="">Geen route</option>
                        @foreach ($routes as $route)<option value="{{ $route->id }}">{{ $route->name }}</option>@endforeach
                    </select>
                </label>
                <label class="block text-sm font-semibold">Woonplaats
                    <input wire:model="hometown" type="text" class="{{ $input }}">
                </label>
                <label class="block text-sm font-semibold">Startnummer
                    <input wire:model="startNumber" type="text" class="{{ $input }}">
                </label>
            </div>
            <label class="block text-sm font-semibold">Omschrijving
                <textarea wire:model="description" rows="4" class="{{ $input }}"></textarea>
            </label>
            <label class="block text-sm font-semibold">Website
                <input wire:model="website" type="url" placeholder="https://" class="{{ $input }}">
                @error('website')<span class="text-sm font-normal text-live">{{ $message }}</span>@enderror
            </label>
            <label class="block text-sm font-semibold">Interne notitie voor de redactie
                <textarea wire:model="notes" rows="2" class="{{ $input }}"></textarea>
            </label>
        </section>

        <section class="space-y-3 rounded-md border border-line bg-white p-4">
            <h2 class="heading-roparun text-xl">Team Captain</h2>
            <p class="text-sm text-muted">Persoonsgegevens: alleen invoeren als de captain weet dat deze intern gebruikt worden.</p>
            <label class="block text-sm font-semibold">Naam
                <input wire:model="captainName" type="text" class="{{ $input }}">
            </label>
            <div class="grid gap-3 sm:grid-cols-2">
                <label class="block text-sm font-semibold">Telefoon
                    <input wire:model="captainPhone" type="tel" class="{{ $input }}">
                </label>
                <label class="block text-sm font-semibold">E-mail
                    <input wire:model="captainEmail" type="email" class="{{ $input }}">
                    @error('captainEmail')<span class="text-sm font-normal text-live">{{ $message }}</span>@enderror
                </label>
            </div>
            <label class="block text-sm font-semibold">Foto (optioneel)
                <input wire:model="photo" type="file" accept="image/*" class="{{ $input }}">
                @error('photo')<span class="text-sm font-normal text-live">{{ $message }}</span>@enderror
            </label>
        </section>

        <div class="flex items-center gap-3">
            <button class="rounded bg-live px-5 py-2 font-semibold text-white hover:opacity-90">Opslaan</button>
            @if ($team)
                <button type="button" wire:click="delete" wire:confirm="Dit team met alle events, verhalen en opbrengsten verwijderen?" class="ml-auto text-sm text-muted hover:text-live">Team verwijderen</button>
            @endif
        </div>
    </form>
</div>
