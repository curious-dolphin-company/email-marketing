<x-guest-layout>
    <h1 class="mb-2 font-heading text-xl font-bold text-navy">{{ __('Verify your email address') }}</h1>
    <div class="mb-4 text-sm text-blue-grey">
        {{ __('Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }}
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 font-medium text-sm text-teal-800">
            {{ __('A new verification link has been sent to the email address you provided during registration.') }}
        </div>
    @endif

    <div class="mt-4 flex items-center justify-between">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <div>
                <x-button.primary>
                    {{ __('Resend verification email') }}
                </x-button.primary>
            </div>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="brand-link text-sm">
                {{ __('Log out') }}
            </button>
        </form>
    </div>
</x-guest-layout>
