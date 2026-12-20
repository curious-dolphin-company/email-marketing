@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-heading font-semibold text-sm text-navy']) }}>
    {{ $value ?? $slot }}
</label>
