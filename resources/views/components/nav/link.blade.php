@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center px-1 pt-1 border-b-2 border-aqua-dark font-heading text-sm font-semibold leading-5 text-navy focus:outline-none focus:border-navy transition duration-150 ease-in-out'
            : 'inline-flex items-center px-1 pt-1 border-b-2 border-transparent font-heading text-sm font-medium leading-5 text-blue-grey hover:text-navy hover:border-aqua focus:outline-none focus:text-navy focus:border-aqua transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
