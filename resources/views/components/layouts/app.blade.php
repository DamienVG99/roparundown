{{-- Studio-layout (licht): regie, inbox en beheer. --}}
@props(['title' => null])
<!doctype html>
<html lang="nl">
<head>
    <x-layouts.head :title="$title" />
</head>
<body class="min-h-screen bg-surface font-sans text-navy antialiased">
    <header class="flex flex-wrap items-center gap-4 border-b border-line bg-white px-6 py-3">
        <a href="{{ route('home') }}"><x-logo /></a>
        <div class="flex-1"></div>
        {{ $status ?? '' }}
        <span class="text-sm text-muted">{{ auth()->user()->name }} · {{ auth()->user()->role->label() }}</span>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="text-sm font-semibold text-roparun hover:text-navy">Uitloggen</button>
        </form>
    </header>

    <nav aria-label="Hoofdmenu" class="flex flex-wrap gap-1 bg-roparun px-4">
        @php
            $user = auth()->user();
            $links = [
                ['regie.rundown', 'Rundown', ['regie']],
                ['regie.inbox', 'Inbox', ['regie']],
                ['schermen.redactie', 'Redactiescherm', ['redactie', 'regie', 'dj', 'nieuwslezer']],
                ['schermen.dj', 'DJ', ['dj', 'regie']],
                ['schermen.nieuws', 'Nieuws', ['nieuwslezer', 'regie']],
                ['teams.index', 'Teams', ['regie', 'redactie', 'verslaggever']],
                ['beheer.uitzending', 'Uitzending', []],
                ['beheer.uursjablonen', 'Uursjablonen', []],
                ['beheer.vaste-items', 'Vaste items', []],
                ['beheer.gebruikers', 'Gebruikers', []],
            ];
        @endphp
        @foreach ($links as [$route, $label, $roles])
            @if ($user->role->value === 'eindredactie' || in_array($user->role->value, $roles, true))
                <a href="{{ route($route) }}"
                   @class([
                       'px-4 py-3 text-sm font-semibold uppercase tracking-wide text-white',
                       'border-b-[3px] border-white' => request()->routeIs($route),
                       'opacity-85 hover:opacity-100' => ! request()->routeIs($route),
                   ])>{{ $label }}</a>
            @endif
        @endforeach
    </nav>

    <main class="px-6 py-6">
        {{ $slot }}
    </main>
    @livewireScripts
</body>
</html>
