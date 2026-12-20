@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full ps-3 pe-4 py-2 border-l-4 border-aqua-dark text-start text-base font-heading font-semibold text-navy bg-aqua-pale focus:outline-none focus:bg-aqua-pale transition duration-150 ease-in-out'
            : 'block w-full ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-heading font-medium text-blue-grey hover:text-navy hover:bg-mist hover:border-aqua focus:outline-none focus:text-navy focus:bg-mist focus:border-aqua transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
