@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'font-medium text-sm text-teal-800']) }}>
        {{ $status }}
    </div>
@endif
