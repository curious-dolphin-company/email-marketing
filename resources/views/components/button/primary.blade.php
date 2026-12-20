@php
    $cssClass = 'inline-flex items-center justify-center gap-2 rounded-lg bg-navy px-4 py-2 border border-transparent font-heading text-sm font-semibold text-white hover:bg-navy-light focus:bg-navy-light active:bg-navy-dark focus:outline-none focus:ring-2 focus:ring-aqua-dark focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed transition ease-in-out duration-150';
@endphp
@if($attributes['href'] ?? false)
<a {{ $attributes->merge(['class' => $cssClass]) }}>
    {{ $slot }}
</a>
@else
<button {{ $attributes->merge(['type' => 'submit', 'class' => $cssClass]) }}>
    {{ $slot }}
</button>
@endif
