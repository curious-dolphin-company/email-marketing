<x-app-layout>
    <x-slot name="header">
        <h2 class="font-heading font-bold text-2xl text-navy leading-tight">
            {{ __('Subscriber') }}
        </h2>
    </x-slot>

    <div class="brand-panel">
        <livewire:subscriber.form :subscriber-id="$subscriberId"/>
    </div>
</x-app-layout>
