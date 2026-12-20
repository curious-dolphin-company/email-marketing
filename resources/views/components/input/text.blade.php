@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-blue-grey/40 bg-white text-navy placeholder-blue-grey/60 focus:border-aqua-dark focus:ring-aqua-dark rounded-lg shadow-sm disabled:bg-mist disabled:text-blue-grey disabled:border-blue-grey/20 disabled:cursor-not-allowed']) }}>
