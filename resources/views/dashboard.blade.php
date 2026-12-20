<x-app-layout>
    <x-slot name="header">
        <h2 class="font-heading font-bold text-2xl text-navy leading-tight">
            {{ __('Dashboard') }}
        </h2>
        <p class="mt-1 text-sm text-blue-grey">
            {{ __('Welcome back, :name.', ['name' => auth()->user()->name]) }}
        </p>
    </x-slot>

    <livewire:dashboard />
</x-app-layout>
