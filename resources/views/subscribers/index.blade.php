<x-app-layout>
    <x-slot name="header">
        <h2 class="font-heading font-bold text-2xl text-navy leading-tight">
            {{ __('Subscribers') }}
        </h2>
    </x-slot>

    <div class="mb-6 brand-panel">
        <h3 class="font-heading text-lg font-semibold text-navy">Share your subscribe form</h3>
        <p class="mt-1 text-sm text-blue-grey">Anyone with this link can join your mailing list.</p>
        <div class="mt-3">
            <label for="subscribe-link" class="sr-only">Subscribe link</label>
            <input id="subscribe-link" type="text" readonly value="{{ route('subscribe.show', auth()->user()->public_id) }}"
                class="block w-full rounded-lg border-blue-grey/40 bg-mist text-sm text-navy shadow-sm focus:border-aqua-dark focus:ring-aqua-dark" />
        </div>
    </div>

    <div class="brand-panel">
        <livewire:subscriber.list />
    </div>
</x-app-layout>
