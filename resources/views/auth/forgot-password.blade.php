<x-guest-layout>
    <h1 class="mb-2 font-heading text-xl font-bold text-navy">{{ __('Forgot your password?') }}</h1>
    <div class="mb-4 text-sm text-blue-grey">
        {{ __('No problem. Let us know your email address and we will email you a password reset link that will allow you to choose a new one.') }}
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <!-- Email Address -->
        <div>
            <x-input.label for="email" :value="__('Email')" />
            <x-input.text id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input.error :messages="$errors->get('email')" class="mt-1" />
        </div>

        <div class="flex items-center justify-end mt-6">
            <x-button.primary>
                {{ __('Email password reset link') }}
            </x-button.primary>
        </div>
    </form>
</x-guest-layout>
