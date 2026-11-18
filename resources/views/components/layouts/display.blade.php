{{-- Schermlayout (donker, groot): redactie-tv, DJ en nieuwslezers. --}}
@props(['title' => null, 'suffix' => 'Radio'])
<!doctype html>
<html lang="nl">
<head>
    <x-layouts.head :title="$title" />
</head>
<body class="min-h-screen bg-night font-sans text-white antialiased">
    <div class="flex min-h-screen flex-col gap-6 p-8">
        <header class="flex items-center gap-4">
            <x-logo dark :suffix="$suffix" />
            <div class="flex-1"></div>
            {{ $header ?? '' }}
        </header>
        {{ $slot }}
    </div>
    @livewireScripts
</body>
</html>
