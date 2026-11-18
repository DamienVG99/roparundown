{{-- Mobiele layout voor verslaggevers: grote knoppen, weinig ruis. --}}
@props(['title' => null])
<!doctype html>
<html lang="nl">
<head>
    <x-layouts.head :title="$title" />
</head>
<body class="min-h-screen bg-surface font-sans text-navy antialiased">
    <header class="flex flex-col gap-1 bg-roparun px-5 pb-4 pt-5 text-white">
        <div class="flex items-center gap-2">
            <span class="heading-roparun text-2xl">Roparun</span>
            <span class="heading-roparun text-lg">Radio</span>
            <div class="flex-1"></div>
            <span class="rounded-full bg-white/20 px-3 py-1 text-sm">{{ auth()->user()->name }}</span>
        </div>
        @if ($title)
            <h1 class="heading-roparun mt-1 text-3xl">{{ $title }}</h1>
        @endif
    </header>
    <main class="flex flex-col gap-4 p-5">
        {{ $slot }}
    </main>
    @livewireScripts
</body>
</html>
