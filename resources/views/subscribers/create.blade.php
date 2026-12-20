<x-app-layout>
    <x-slot name="header">
        <h2 class="font-heading font-bold text-2xl text-navy leading-tight">
            {{ __('Create Campaign') }}
        </h2>
    </x-slot>

    <div class="brand-panel">
        <livewire:subscriber.form />
    </div>
</x-app-layout>
