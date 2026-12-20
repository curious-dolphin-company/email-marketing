@props([
    'label',
    'hint' => null,
    'href' => null,
])

<div {{ $attributes->merge(['class' => 'brand-panel border-l-4 border-l-aqua']) }}>
    <p class="font-heading text-sm font-semibold text-blue-grey">
        {{ $label }}
    </p>

    @if ($href)
        <a href="{{ $href }}" class="mt-2 block font-heading text-3xl font-bold tracking-tight text-navy underline decoration-aqua decoration-2 underline-offset-4 hover:text-navy-light">
            {{ $slot }}
        </a>
    @else
        <p class="mt-2 font-heading text-3xl font-bold tracking-tight text-navy">
            {{ $slot }}
        </p>
    @endif

    @if ($hint)
        <p class="mt-1 text-sm text-blue-grey">
            {{ $hint }}
        </p>
    @endif
</div>
