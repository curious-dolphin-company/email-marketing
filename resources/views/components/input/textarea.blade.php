@props(['disabled' => false])

<textarea
	@disabled($disabled)
	{{ $attributes->merge(['class' => 'border-blue-grey/40 bg-white text-navy placeholder-blue-grey/60 focus:border-aqua-dark focus:ring-aqua-dark rounded-lg shadow-sm']) }}
></textarea>
