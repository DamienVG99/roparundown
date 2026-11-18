@props(['dark' => false, 'suffix' => 'Radio'])
<span {{ $attributes->merge(['class' => 'inline-flex items-baseline gap-1.5']) }}>
    <span class="heading-roparun text-2xl tracking-wide {{ $dark ? 'text-[#FF5A4E]' : 'text-live' }}">Roparun</span>
    <span class="heading-roparun text-lg {{ $dark ? 'text-white' : 'text-navy' }}">{{ $suffix }}</span>
</span>
