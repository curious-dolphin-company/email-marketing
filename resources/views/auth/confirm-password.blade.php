<x-guest-layout>
    <h1 class="mb-2 font-heading text-xl font-bold text-navy">{{ __('Confirm your password') }}</h1>
    <div class="mb-4 text-sm text-blue-grey">
        {{ __('This is a secure area of the application. Please confirm your password before continuing.') }}
    </div>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <!-- Password -->
        <div>
            <x-input.label for="password" :value="__('Password')" />

            <x-input.text id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input.error :messages="$errors->get('password')" class="mt-1" />
        </div>

        <div class="flex justify-end mt-6">
            <x-button.primary>
                {{ __('Confirm') }}
            </x-button.primary>
        </div>
    </form>
</x-guest-layout>
