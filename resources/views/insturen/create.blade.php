@php
    $recent = auth()->user()->submissions()->withCount('files')->latest()->limit(8)->get();
@endphp
<x-layouts.mobile title="Item insturen">
    @vite('resources/js/upload.js')
    <style>[x-cloak]{display:none !important}</style>

    <a href="{{ route('teams.licht') }}" class="rounded-md border-2 border-navy bg-white px-4 py-3 text-center text-lg font-bold text-navy">Teamatlas: zoek een team</a>

    <div x-data="uploader({
            storeUrl: '{{ route('insturen.items.store') }}',
            uploadUrl: '{{ route('insturen.uploads.chunk', 'KEY') }}',
            statusUrl: '{{ route('insturen.uploads.status', 'KEY') }}',
        })" class="flex flex-col gap-4">

        <div x-show="!online" x-cloak class="rounded-md bg-pennant/20 p-3 text-sm font-semibold">
            Geen verbinding. Houd deze pagina open: het insturen gaat vanzelf verder zodra je weer bereik hebt.
        </div>

        {{-- Klaar --}}
        <div x-show="finished" x-cloak class="flex flex-col gap-3 rounded-md bg-white p-5 text-center">
            <p class="heading-roparun text-2xl">Ingestuurd!</p>
            <p class="text-muted">De regie ziet je item nu in de inbox.</p>
            <a href="{{ route('insturen.create') }}" class="rounded-md bg-live px-4 py-4 text-lg font-bold uppercase text-white">Nog een item insturen</a>
        </div>

        <form x-show="!finished" @submit.prevent="send" class="flex flex-col gap-4">
            <label class="flex flex-col gap-1">
                <span class="text-sm font-semibold uppercase tracking-wide text-muted">Titel</span>
                <input x-model="title" :disabled="sending" maxlength="150" required placeholder="Bijv. Aankomst team bij Calais"
                       class="rounded-md border border-line bg-white px-4 py-3 text-lg">
            </label>

            <label class="flex flex-col gap-1">
                <span class="text-sm font-semibold uppercase tracking-wide text-muted">Context voor de regie</span>
                <textarea x-model="context" :disabled="sending" rows="3" maxlength="2000"
                          placeholder="Wat is het, wie praat er, wat mag er wel of niet uit?"
                          class="rounded-md border border-line bg-white px-4 py-3 text-lg"></textarea>
            </label>

            <label class="flex flex-col gap-1">
                <span class="text-sm font-semibold uppercase tracking-wide text-muted">Locatie</span>
                <input x-model="location" :disabled="sending" maxlength="150" placeholder="Bijv. Boulogne-sur-Mer"
                       class="rounded-md border border-line bg-white px-4 py-3 text-lg">
            </label>

            <div class="flex flex-col gap-2">
                <span class="text-sm font-semibold uppercase tracking-wide text-muted">Bestanden (audio, foto, video; liefst korter dan 3 minuten)</span>
                <label class="flex cursor-pointer items-center justify-center rounded-md border-2 border-dashed border-roparun bg-white px-4 py-5 text-lg font-bold text-roparun">
                    + Bestand toevoegen
                    <input type="file" multiple accept="audio/*,video/*,image/*" class="sr-only" :disabled="sending" @change="pick">
                </label>

                <template x-for="f in files" :key="f.id">
                    <div class="flex flex-col gap-1 rounded-md bg-white p-3">
                        <div class="flex items-center gap-2">
                            <span class="min-w-0 flex-1 truncate font-semibold" x-text="f.name"></span>
                            <span class="text-sm text-muted" x-text="size(f.size)"></span>
                            <button type="button" x-show="!sending && f.state === 'wacht'" @click="remove(f.id)"
                                    class="px-2 text-xl text-muted" aria-label="Verwijderen">×</button>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-line">
                            <div class="h-full bg-roparun transition-all" :style="`width: ${Math.round(f.sent / f.size * 100)}%`"></div>
                        </div>
                        <span class="text-xs text-muted" x-text="{wacht: 'Wacht', bezig: 'Bezig met uploaden', klaar: 'Binnen', fout: 'Mislukt'}[f.state]"></span>
                    </div>
                </template>
            </div>

            <div x-show="sending" x-cloak class="flex flex-col gap-1">
                <div class="h-3 overflow-hidden rounded-full bg-line"><div class="h-full bg-pennant transition-all" :style="`width: ${percent}%`"></div></div>
                <p class="text-sm text-muted">
                    <span x-text="percent + '%'"></span> verstuurd. Houd deze pagina open.
                    <span x-show="retryIn > 0">Nieuwe poging over <span x-text="retryIn"></span> s…</span>
                </p>
            </div>

            <p x-show="error" x-text="error" x-cloak class="rounded-md bg-live/10 p-3 text-sm font-semibold text-live"></p>

            <button type="submit" :disabled="!canSend"
                    class="rounded-md bg-live px-4 py-4 text-lg font-bold uppercase text-white disabled:opacity-40"
                    x-text="sending ? 'Bezig met insturen…' : (error ? 'Opnieuw proberen' : 'Insturen')"></button>
        </form>

        @if ($recent->isNotEmpty())
            <section class="flex flex-col gap-2">
                <h2 class="heading-roparun text-xl">Eerder ingestuurd</h2>
                @foreach ($recent as $item)
                    <div class="flex items-center gap-2 rounded-md bg-white p-3">
                        <span class="min-w-0 flex-1 truncate font-semibold">{{ $item->title }}</span>
                        <span class="text-xs text-muted">{{ $item->files_count }} {{ $item->files_count === 1 ? 'bestand' : 'bestanden' }}</span>
                        <span class="rounded-full bg-surface px-2 py-1 text-xs font-semibold">{{ $item->status->label() }}</span>
                    </div>
                @endforeach
            </section>
        @endif
    </div>
</x-layouts.mobile>
