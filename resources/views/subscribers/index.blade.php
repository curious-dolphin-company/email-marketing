<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Subscribers') }}
        </h2>
    </x-slot>

    <div class="mb-6 rounded-lg bg-white p-6 shadow-sm sm:rounded-lg">
        <h3 class="text-lg font-semibold text-gray-900">Share your subscribe form</h3>
        <p class="mt-1 text-sm text-gray-600">Anyone with this link can join your mailing list.</p>
        <div class="mt-3">
            <label for="subscribe-link" class="sr-only">Subscribe link</label>
            <input id="subscribe-link" type="text" readonly value="{{ route('subscribe.show', auth()->user()->public_id) }}"
                class="block w-full rounded-lg border-gray-300 bg-gray-50 text-sm text-gray-700 shadow-sm" />
        </div>
    </div>

    <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
        <livewire:subscriber.list />
    </div>
</x-app-layout>
