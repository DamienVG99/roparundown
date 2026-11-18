<div class="mx-auto grid max-w-6xl gap-6 lg:grid-cols-[1fr_22rem]">
    <section>
        <h1 class="heading-roparun text-3xl">Gebruikers en verslaggevers</h1>
        <p class="mt-1 text-muted">Studiomedewerkers loggen in met e-mail en wachtwoord. Verslaggevers krijgen een persoonlijke link die je ze appt.</p>

        @if ($link && $linkUser)
            <div class="mt-4 rounded-md border border-roparun bg-roparun/10 p-4">
                <div class="font-semibold">Inloglink voor {{ $linkUser->name }}</div>
                <p class="text-sm text-muted">Kopieer en deel deze link nu: hij wordt hierna niet meer getoond en is 30 dagen geldig. Een nieuwe link maken laat de oude vervallen.</p>
                <input readonly value="{{ $link }}" onclick="this.select()" class="mt-2 w-full rounded border border-line bg-white px-3 py-2 font-mono text-sm">
                <button wire:click="closeLink" class="mt-2 text-sm font-semibold text-roparun hover:text-navy">Sluiten</button>
            </div>
        @endif

        <div class="mt-4 overflow-hidden rounded-md border border-line bg-white">
            @foreach ($users as $user)
                <div wire:key="user-{{ $user->id }}" class="flex flex-wrap items-center gap-3 border-b border-line px-4 py-3 last:border-0">
                    <div class="min-w-0 flex-1">
                        <div class="font-semibold">{{ $user->name }} @if ($user->team)<span class="font-normal text-muted">· {{ $user->team }}</span>@endif</div>
                        <div class="text-sm text-muted">
                            {{ $user->role->label() }}
                            @unless (str_ends_with($user->email, '@roparun.invalid')) · {{ $user->email }} @endunless
                            @if ($user->phone) · {{ $user->phone }} @endif
                        </div>
                    </div>
                    @if ($user->role->usesMagicLink())
                        <button wire:click="newLink({{ $user->id }})" wire:confirm="Een nieuwe link maken? De oude link werkt dan niet meer." class="text-sm font-semibold text-roparun hover:text-navy">Nieuwe inloglink</button>
                    @endif
                    <button wire:click="edit({{ $user->id }})" class="text-sm font-semibold text-roparun hover:text-navy">Bewerken</button>
                    @if ($user->id !== auth()->id())
                        <button wire:click="delete({{ $user->id }})" wire:confirm="{{ $user->name }} verwijderen?" class="text-sm text-muted hover:text-live">Verwijderen</button>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    <aside>
        <form wire:submit="save" class="space-y-3 rounded-md border border-line bg-white p-4">
            <h2 class="heading-roparun text-xl">{{ $editingId ? 'Gebruiker bewerken' : 'Nieuwe gebruiker' }}</h2>

            <label class="block text-sm font-semibold">Naam
                <input wire:model="name" class="mt-1 w-full rounded border border-line px-3 py-2 font-normal">
                @error('name')<span class="font-normal text-live">{{ $message }}</span>@enderror
            </label>

            <label class="block text-sm font-semibold">Rol
                <select wire:model.live="role" class="mt-1 w-full rounded border border-line px-3 py-2 font-normal">
                    @foreach ($roles as $r)<option value="{{ $r->value }}">{{ $r->label() }}</option>@endforeach
                </select>
            </label>

            <label class="block text-sm font-semibold">E-mailadres @if ($role === 'verslaggever')<span class="font-normal text-muted">(niet nodig)</span>@endif
                <input wire:model="email" type="email" class="mt-1 w-full rounded border border-line px-3 py-2 font-normal">
                @error('email')<span class="font-normal text-live">{{ $message }}</span>@enderror
            </label>

            @if ($role !== 'verslaggever')
                <label class="block text-sm font-semibold">Wachtwoord @if ($editingId)<span class="font-normal text-muted">(leeg = ongewijzigd)</span>@endif
                    <input wire:model="password" type="password" autocomplete="new-password" class="mt-1 w-full rounded border border-line px-3 py-2 font-normal">
                    @error('password')<span class="font-normal text-live">{{ $message }}</span>@enderror
                </label>
            @else
                <label class="block text-sm font-semibold">Team / voertuig
                    <input wire:model="team" placeholder="auto 1" class="mt-1 w-full rounded border border-line px-3 py-2 font-normal">
                </label>
            @endif

            <label class="block text-sm font-semibold">Telefoon
                <input wire:model="phone" class="mt-1 w-full rounded border border-line px-3 py-2 font-normal">
            </label>

            <div class="flex gap-2">
                <button class="rounded bg-live px-4 py-2 font-semibold text-white hover:opacity-90">Opslaan</button>
                @if ($editingId)<button type="button" wire:click="cancel" class="rounded px-4 py-2 text-muted hover:text-navy">Annuleren</button>@endif
            </div>
        </form>
    </aside>
</div>
