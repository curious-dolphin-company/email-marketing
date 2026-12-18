<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
        </h2>
        <p class="mt-1 text-sm text-gray-600">
            {{ __('Welcome back, :name.', ['name' => auth()->user()->name]) }}
        </p>
    </x-slot>

    <livewire:dashboard />
</x-app-layout>
