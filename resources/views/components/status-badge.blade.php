@props([
    'status'
])

@php
	$klass = 'inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-0.5 font-heading text-xs font-semibold ';
	$klass .= match ($status) {
		'success', 'sent', 'active' => ' bg-aqua-pale text-navy ring-1 ring-inset ring-aqua-dark/40',
		'scheduled' => ' bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-300',
		'warn' => ' bg-amber-50 text-amber-800 ring-1 ring-inset ring-amber-300',
		'danger', 'failed' => ' bg-red-50 text-red-700 ring-1 ring-inset ring-red-200',
		'info', 'sending' => ' bg-navy text-white',
		default => ' bg-mist text-blue-grey ring-1 ring-inset ring-blue-grey/20',
	};

@endphp

<span {{ $attributes->merge([ 'class' => $klass ]) }} >
    {{ $slot }}
</span>
