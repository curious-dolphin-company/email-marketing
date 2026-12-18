<x-public-minimal-layout>
    <div class="min-h-[70vh] flex items-center justify-center px-6 py-12">
        <section class="w-full max-w-lg rounded-2xl bg-white p-8 shadow-sm ring-1 ring-gray-200 sm:p-10">
            <p class="text-sm font-semibold tracking-[0.18em] text-indigo-600">{{ $owner->name }}</p>
            <h1 class="mt-3 text-3xl font-bold tracking-tight text-gray-900">Join the mailing list</h1>
            <p class="mt-3 text-gray-600">Sign up to receive future updates. You can unsubscribe at any time. Emails may include a small image to estimate opens; some email apps block or preload it, so counts can be approximate.</p>

            @if (session('subscribe_status'))
                <div role="status" class="mt-6 rounded-lg bg-green-50 p-4 text-sm text-green-800">
                    {{ session('subscribe_status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('subscribe.store', $owner->public_id) }}" class="mt-8 space-y-5">
                @csrf
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700">Name</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="255" autocomplete="name"
                        class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email"
                        class="mt-1 block w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    Subscribe
                </button>
            </form>
        </section>
    </div>
</x-public-minimal-layout>
