@props([
    'severity' => 'info',
])

@php
	$klass = 'rounded-lg border px-4 py-3 text-sm ';
	$klass .= match ($severity) {
		'success' => ' border-aqua bg-aqua-pale text-navy',
		'warn' => ' border-amber-300 bg-amber-50 text-amber-900',
		'danger' => ' border-red-200 bg-red-50 text-red-800',
		'info' => ' border-aqua bg-mist text-navy',
		default => ' border-aqua bg-mist text-navy',
	};

@endphp

<div {{ $attributes->merge([ 'class' => $klass ]) }} >
    {{ $slot }}
</div>
