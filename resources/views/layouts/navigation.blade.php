<nav x-data="{ open: false }" class="bg-white border-b border-aqua-pale">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center gap-3">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3" aria-label="{{ config('app.name', 'Dolphin Wave') }} dashboard">
                        <x-application-logo class="block h-10 w-auto" />
                        <span class="hidden md:flex flex-col leading-tight">
                            <span class="font-heading text-sm font-semibold text-navy">Dolphin Wave</span>
                            <span class="text-[11px] text-blue-grey">Email Newsletters &amp; Marketing</span>
                        </span>
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav.link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('Dashboard') }}
                    </x-nav.link>
                    <x-nav.link :href="route('campaigns.index')" :active="request()->routeIs('campaigns.*')">
                        {{ __('Campaigns') }}
                    </x-nav.link>
                    <x-nav.link :href="route('subscribers.index')" :active="request()->routeIs('subscribers.*')">
                        {{ __('Subscribers') }}
                    </x-nav.link>
                    <x-nav.link :href="route('assets.index')" :active="request()->routeIs('assets.*')">
                        {{ __('Assets') }}
                    </x-nav.link>
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-blue-grey bg-white hover:text-navy hover:bg-mist focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" aria-label="Toggle navigation" class="inline-flex items-center justify-center p-2 rounded-md text-blue-grey hover:text-navy hover:bg-mist focus:outline-none focus:bg-mist focus:text-navy transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-nav.link-responsive :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-nav.link-responsive>
            <x-nav.link-responsive :href="route('campaigns.index')" :active="request()->routeIs('campaigns.*')">
                {{ __('Campaigns') }}
            </x-nav.link-responsive>
            <x-nav.link-responsive :href="route('subscribers.index')" :active="request()->routeIs('subscribers.*')">
                {{ __('Subscribers') }}
            </x-nav.link-responsive>
            <x-nav.link-responsive :href="route('assets.index')" :active="request()->routeIs('assets.*')">
                {{ __('Assets') }}
            </x-nav.link-responsive>
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-aqua-pale">
            <div class="px-4">
                <div class="font-medium text-base text-navy">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-blue-grey">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-nav.link-responsive :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-nav.link-responsive>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-nav.link-responsive :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-nav.link-responsive>
                </form>
            </div>
        </div>
    </div>
</nav>
