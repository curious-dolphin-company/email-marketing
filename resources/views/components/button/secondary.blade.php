@php
    $cssClass = 'inline-flex items-center justify-center gap-2 rounded-lg bg-white px-4 py-2 border border-navy/40 font-heading text-sm font-semibold text-navy hover:bg-aqua-pale hover:border-navy focus:outline-none focus:ring-2 focus:ring-aqua-dark focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed transition ease-in-out duration-150';
@endphp
@if($attributes['href'] ?? false)
<a {{ $attributes->merge(['class' => $cssClass]) }}>
    {{ $slot }}
</a>
@else
<button {{ $attributes->merge(['type' => 'button', 'class' => $cssClass]) }}>
    {{ $slot }}
</button>
@endif
