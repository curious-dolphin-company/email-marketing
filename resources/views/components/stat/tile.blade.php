@props([
    'label',
    'hint' => null,
    'href' => null,
])

<div {{ $attributes->merge(['class' => 'bg-white overflow-hidden shadow-sm sm:rounded-lg p-6']) }}>
    <p class="text-sm font-medium text-gray-500">
        {{ $label }}
    </p>

    @if ($href)
        <a href="{{ $href }}" class="mt-2 block text-3xl font-semibold tracking-tight text-gray-900 hover:text-gray-600">
            {{ $slot }}
        </a>
    @else
        <p class="mt-2 text-3xl font-semibold tracking-tight text-gray-900">
            {{ $slot }}
        </p>
    @endif

    @if ($hint)
        <p class="mt-1 text-sm text-gray-500">
            {{ $hint }}
        </p>
    @endif
</div>
