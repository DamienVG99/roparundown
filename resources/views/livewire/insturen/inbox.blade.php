<div wire:poll.15s class="grid gap-6 lg:grid-cols-[22rem_1fr]">
    {{-- Lijst --}}
    <section class="flex flex-col gap-3">
        <div class="flex items-center gap-2">
            <h1 class="heading-roparun flex-1 text-3xl">Inbox</h1>
            <select wire:model.live="filter" class="rounded-md border border-line bg-white px-3 py-2 text-sm">
                <option value="open">Open</option>
                <option value="alles">Alles</option>
            </select>
        </div>

        @forelse ($submissions as $s)
            @php
                $total = $s->files->sum('size_bytes');
                $got = $s->files->sum('received_bytes');
            @endphp
            <button wire:click="select({{ $s->id }})" wire:key="s{{ $s->id }}"
                    @class([
                        'flex flex-col gap-1 rounded-md border bg-white p-3 text-left',
                        'border-roparun ring-2 ring-roparun/30' => $selectedId === $s->id,
                        'border-line' => $selectedId !== $s->id,
                    ])>
                <span class="flex items-center gap-2">
                    <span class="flex-1 truncate font-bold">{{ $s->title }}</span>
                    <span @class(['rounded-full px-2 py-0.5 text-xs font-semibold text-white', 'bg-pennant' => $s->status->value === 'new', 'bg-muted' => $s->status->value !== 'new'])>{{ $s->status->label() }}</span>
                </span>
                <span class="text-sm text-muted">{{ $s->reporter->name }} · {{ $s->created_at->format('H:i') }}@if ($s->location) · {{ $s->location }}@endif · {{ $s->files->count() }} bestand(en)</span>
                @if ($s->status->value === 'uploading' && $total > 0)
                    <span class="h-1.5 overflow-hidden rounded-full bg-line"><span class="block h-full bg-roparun" style="width: {{ round($got / $total * 100) }}%"></span></span>
                @endif
            </button>
        @empty
            <p class="rounded-md bg-white p-4 text-muted">Nog niets ingestuurd.</p>
        @endforelse
    </section>

    {{-- Detail --}}
    <section>
        @if ($selected)
            <div class="flex flex-col gap-4 rounded-md bg-white p-5" wire:key="detail{{ $selected->id }}">
                <div>
                    <h2 class="heading-roparun text-2xl">{{ $selected->title }}</h2>
                    <p class="text-sm text-muted">{{ $selected->reporter->name }} · {{ $selected->created_at->format('d-m H:i') }}@if ($selected->location) · {{ $selected->location }}@endif</p>
                    @if ($selected->context)
                        <p class="mt-2 whitespace-pre-line rounded-md bg-surface p-3">{{ $selected->context }}</p>
                    @endif
                </div>

                <div class="flex flex-col gap-3">
                    @foreach ($selected->files as $f)
                        <div class="flex flex-col gap-1" wire:key="f{{ $f->id }}">
                            <span class="text-sm font-semibold">{{ $f->original_name }}
                                <span class="font-normal text-muted">
                                    @if ($f->duration_seconds) · {{ gmdate('i:s', $f->duration_seconds) }}@endif
                                    · {{ number_format($f->size_bytes / 1048576, 1, ',', '.') }} MB
                                </span>
                            </span>
                            @if ($f->upload_status->value !== 'complete')
                                <span class="text-sm text-pennant">Nog bezig: {{ $f->size_bytes ? round($f->received_bytes / $f->size_bytes * 100) : 0 }}% binnen</span>
                            @elseif (str_starts_with((string) $f->mime_type, 'audio/'))
                                <audio controls preload="none" class="w-full" src="{{ route('regie.inbox.file', $f) }}"></audio>
                            @elseif (str_starts_with((string) $f->mime_type, 'video/'))
                                <video controls preload="metadata" class="max-h-80 w-full rounded-md bg-night" src="{{ route('regie.inbox.file', $f) }}"></video>
                            @elseif (str_starts_with((string) $f->mime_type, 'image/'))
                                <img class="max-h-80 rounded-md" src="{{ route('regie.inbox.file', $f) }}" alt="{{ $f->original_name }}">
                            @endif
                            @if ($f->upload_status->value === 'complete')
                                <a class="text-sm font-semibold text-roparun" href="{{ route('regie.inbox.file', $f) }}" download="{{ $f->original_name }}">Downloaden</a>
                            @endif
                        </div>
                    @endforeach
                </div>

                @if ($selected->status->value === 'scheduled')
                    <p class="rounded-md bg-surface p-3 font-semibold">Staat in de rundown.</p>
                @elseif ($selected->status->value === 'uploading')
                    <p class="rounded-md bg-surface p-3 text-muted">Wacht tot alle bestanden binnen zijn.</p>
                @else
                    <div class="flex flex-col gap-3 rounded-md border border-line p-4">
                        <h3 class="heading-roparun text-lg">In vrij blok zetten</h3>
                        @if ($flexBlocks->isEmpty())
                            <p class="text-sm text-muted">Er zijn geen vrije blokken meer gepland.</p>
                        @else
                            <label class="flex flex-col gap-1 text-sm">
                                <span class="font-semibold text-muted">Vrij blok</span>
                                <select wire:model="flexId" class="rounded-md border border-line px-3 py-2 text-base">
                                    @foreach ($flexBlocks as $b)
                                        <option value="{{ $b->id }}">{{ $b->hour->starts_at->format('D H:i') }} · {{ $b->title }} ({{ intdiv($b->planned_duration_seconds, 60) }} min over)</option>
                                    @endforeach
                                </select>
                                @error('flexId') <span class="text-live">{{ $message }}</span> @enderror
                            </label>
                            <div class="flex items-end gap-2 text-sm">
                                <label class="flex w-24 flex-col gap-1"><span class="font-semibold text-muted">Minuten</span>
                                    <input type="number" min="0" max="60" wire:model="minutes" class="rounded-md border border-line px-3 py-2 text-base"></label>
                                <label class="flex w-24 flex-col gap-1"><span class="font-semibold text-muted">Seconden</span>
                                    <input type="number" min="0" max="59" wire:model="seconds" class="rounded-md border border-line px-3 py-2 text-base"></label>
                                @error('minutes') <span class="text-live">{{ $message }}</span> @enderror
                            </div>
                            <label class="flex flex-col gap-1 text-sm">
                                <span class="font-semibold text-muted">Notitie voor DJ/presentator (leeg = context van de verslaggever)</span>
                                <textarea wire:model="note" rows="2" class="rounded-md border border-line px-3 py-2 text-base"></textarea>
                            </label>
                            <button wire:click="place" class="self-start rounded-md bg-live px-5 py-3 font-bold uppercase text-white">Zet in rundown</button>
                        @endif
                    </div>
                @endif

                <div class="flex gap-3 text-sm font-semibold">
                    @if ($selected->status->value === 'new')
                        <button wire:click="markReviewed({{ $selected->id }})" class="text-roparun">Markeer als beoordeeld</button>
                    @endif
                    @if ($selected->status->value === 'archived')
                        <button wire:click="restore({{ $selected->id }})" class="text-roparun">Terugzetten</button>
                    @elseif ($selected->status->value !== 'scheduled')
                        <button wire:click="archive({{ $selected->id }})" class="text-muted">Archiveren</button>
                    @endif
                </div>
            </div>
        @else
            <p class="rounded-md bg-white p-8 text-muted">Kies links een ingestuurd item.</p>
        @endif
    </section>
</div>
