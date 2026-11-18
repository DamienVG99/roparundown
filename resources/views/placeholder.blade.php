{{-- Tijdelijke pagina: wordt vervangen door het werkpakket dat deze route bezit. --}}
@php
    $layout = $layout ?? 'app';
@endphp
<x-dynamic-component :component="'layouts.'.$layout" :title="$title">
    <div class="rounded-md bg-white p-8 {{ $layout === 'display' ? 'text-navy' : '' }}">
        <h1 class="heading-roparun text-3xl">{{ $title }}</h1>
        <p class="mt-2 text-muted">Dit onderdeel wordt nog gebouwd.</p>
    </div>
</x-dynamic-component>
