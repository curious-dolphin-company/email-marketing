<x-public-minimal-layout>
    <div class="min-h-[70vh] flex items-center justify-center px-6 py-12">
        <section class="w-full max-w-lg rounded-2xl bg-white p-8 shadow-card ring-1 ring-aqua-pale sm:p-10">
            <p class="font-heading text-sm font-semibold text-aqua-dark">{{ $owner->name }}</p>
            <h1 class="mt-3 font-heading text-3xl font-bold tracking-tight text-navy">Join the mailing list</h1>
            <p class="mt-3 text-blue-grey">Sign up to receive future updates. You can unsubscribe at any time. Emails may include a small image to estimate opens; some email apps block or preload it, so counts can be approximate.</p>

            @if (session('subscribe_status'))
                <div role="status" class="mt-6 rounded-lg bg-aqua-pale p-4 text-sm text-navy">
                    {{ session('subscribe_status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('subscribe.store', $owner->public_id) }}" class="mt-8 space-y-5">
                @csrf
                <div>
                    <label for="name" class="block font-heading text-sm font-semibold text-navy">Name</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="255" autocomplete="name"
                        class="mt-1 block w-full rounded-lg border-blue-grey/40 bg-white text-navy shadow-sm focus:border-aqua-dark focus:ring-aqua-dark">
                    @error('name') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="email" class="block font-heading text-sm font-semibold text-navy">Email address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email"
                        class="mt-1 block w-full rounded-lg border-blue-grey/40 bg-white text-navy shadow-sm focus:border-aqua-dark focus:ring-aqua-dark">
                    @error('email') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="w-full rounded-lg bg-navy px-4 py-3 font-heading text-sm font-semibold text-white shadow-sm hover:bg-navy-light focus:outline-none focus:ring-2 focus:ring-aqua-dark focus:ring-offset-2">
                    Subscribe
                </button>
            </form>
            <p class="mt-6 text-center text-xs text-blue-grey">{{ config('app.name', 'Dolphin Wave') }} · Technology that makes sense for your business.</p>
        </section>
    </div>
</x-public-minimal-layout>
