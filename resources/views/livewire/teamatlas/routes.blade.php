<div class="mx-auto grid max-w-5xl gap-6 md:grid-cols-2">
    <section>
        <a href="{{ route('teams.index') }}" class="text-sm font-semibold text-roparun hover:text-navy">← Teams</a>
        <h1 class="heading-roparun mt-2 text-3xl">Routes</h1>
        <p class="mt-1 text-muted">Elk team rijdt één route. De route is het basisfilter in de teamatlas.</p>

        <div class="mt-4 overflow-hidden rounded-md border border-line bg-white">
            @forelse ($routes as $route)
                <div wire:key="route-{{ $route->id }}" class="flex items-center gap-3 border-b border-line px-4 py-3 last:border-0">
                    <input type="text" value="{{ $route->name }}" wire:change="rename({{ $route->id }}, $event.target.value)"
                           class="min-w-0 flex-1 rounded border border-transparent px-2 py-1 font-semibold hover:border-line">
                    <span class="text-sm text-muted">{{ $route->teams_count }} team(s)</span>
                    <button wire:click="delete({{ $route->id }})" wire:confirm="Route '{{ $route->name }}' verwijderen? Teams en verslaggevers raken hun route kwijt." class="text-sm text-muted hover:text-live">Verwijderen</button>
                </div>
            @empty
                <p class="p-6 text-muted">Nog geen routes.</p>
            @endforelse
        </div>

        <form wire:submit="add" class="mt-3 flex gap-2">
            <input wire:model="name" type="text" placeholder="Naam van de nieuwe route" class="min-w-0 flex-1 rounded border border-line px-3 py-2">
            <button class="rounded bg-live px-4 py-2 font-semibold text-white hover:opacity-90">Toevoegen</button>
        </form>
        @error('name')<span class="text-sm text-live">{{ $message }}</span>@enderror
    </section>

    <section>
        <h2 class="heading-roparun text-2xl">Verslaggevers per route</h2>
        <p class="mt-1 text-muted">Een verslaggever ziet in de teamatlas alleen de teams van de eigen route.</p>
        <div class="mt-4 overflow-hidden rounded-md border border-line bg-white">
            @forelse ($reporters as $reporter)
                <div wire:key="reporter-{{ $reporter->id }}" class="flex items-center gap-3 border-b border-line px-4 py-3 last:border-0">
                    <span class="flex-1 font-semibold">{{ $reporter->name }}</span>
                    <select wire:change="setReporterRoute({{ $reporter->id }}, $event.target.value)" class="rounded border border-line px-2 py-1">
                        <option value="">Geen route</option>
                        @foreach ($routes as $route)
                            <option value="{{ $route->id }}" @selected($reporter->team_route_id === $route->id)>{{ $route->name }}</option>
                        @endforeach
                    </select>
                </div>
            @empty
                <p class="p-6 text-muted">Nog geen verslaggevers.</p>
            @endforelse
        </div>
    </section>
</div>
