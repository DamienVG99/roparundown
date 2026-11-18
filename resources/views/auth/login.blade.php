<!doctype html>
<html lang="nl">
<head>
    <x-layouts.head title="Inloggen" />
</head>
<body class="flex min-h-screen items-center justify-center bg-navy p-4 font-sans text-navy antialiased">
    <form method="POST" action="{{ url('/login') }}" class="flex w-full max-w-sm flex-col gap-4 rounded-md bg-white p-8">
        @csrf
        <x-logo />
        <h1 class="heading-roparun text-3xl">Inloggen</h1>

        <label for="email" class="text-sm font-semibold">E-mail</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
               class="rounded border border-flex px-3 py-2 text-base">

        <label for="password" class="text-sm font-semibold">Wachtwoord</label>
        <input id="password" name="password" type="password" required
               class="rounded border border-flex px-3 py-2 text-base">

        @error('email')
            <p class="text-sm font-semibold text-live">{{ $message }}</p>
        @enderror

        <button class="min-h-11 rounded bg-live px-4 font-bold uppercase tracking-wide text-white">Inloggen</button>
        <p class="text-sm text-muted">Verslaggever? Gebruik de persoonlijke link die je van de regie hebt gekregen.</p>
    </form>
</body>
</html>
