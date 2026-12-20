@props([
    'points' => [],
    'color' => 'bg-aqua-dark',
    'empty' => null,
    'label' => null,
])

<div {{ $attributes->merge(['class' => 'mt-4']) }}>
    @if (count($points) === 0)
        <p class="text-sm text-blue-grey">
            {{ $empty ?? __('No data to show yet.') }}
        </p>
    @else
        <div
            class="flex items-end gap-0.5 h-32"
            role="img"
            aria-label="{{ $label ?? __('Chart') }}"
        >
            @foreach ($points as $point)
                <div
                    class="flex-1 flex flex-col justify-end h-full group"
                    title="{{ $point['label'] }}: {{ $point['value'] }}"
                >
                    <div
                        class="w-full rounded-t {{ $color }} group-hover:opacity-70 transition-opacity"
                        style="height: {{ $point['percent'] }}%"
                    ></div>
                </div>
            @endforeach
        </div>

        <div class="mt-2 flex justify-between text-xs text-blue-grey">
            <span>{{ $points[0]['label'] }}</span>
            <span>{{ $points[intdiv(count($points), 2)]['label'] }}</span>
            <span>{{ $points[count($points) - 1]['label'] }}</span>
        </div>
    @endif
</div>
