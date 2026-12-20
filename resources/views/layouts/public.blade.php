<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Dolphin Wave') }}</title>

        <link rel="icon" type="image/svg+xml" href="/favicon.svg">
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
        <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16.png">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        <!-- Brand typography: Avenir Next for headings, Helvetica Neue for body -->

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="font-sans text-navy antialiased bg-white">
        <header class="w-full lg:max-w-4xl text-sm mx-auto mb-6 not-has-[nav]:hidden">
            @if (Route::has('login'))
                <nav class="flex items-center justify-between gap-4 px-4 pt-4 lg:px-0">
                    <a href="/" class="flex items-center gap-2">
                        <x-application-logo class="block h-10 w-auto" />
                        <span class="font-heading text-sm font-semibold text-navy">Dolphin Wave</span>
                    </a>
                    <div class="flex items-center gap-4">
                        @auth
                            <a
                                href="{{ url('/dashboard') }}"
                                class="inline-block px-5 py-2 border border-aqua-dark text-navy hover:bg-aqua-pale rounded-md text-sm font-medium leading-normal"
                            >
                                Dashboard
                            </a>
                        @else
                            <a
                                href="{{ route('login') }}"
                                class="inline-block px-5 py-2 text-navy hover:bg-mist rounded-md text-sm font-medium leading-normal"
                            >
                                Log in
                            </a>

                            @if (Route::has('register'))
                                <a
                                    href="{{ route('register') }}"
                                    class="inline-block px-5 py-2 bg-navy text-white hover:bg-navy-light rounded-md text-sm font-medium leading-normal">
                                    Register
                                </a>
                            @endif
                        @endauth
                    </div>
                </nav>
            @endif
        </header>

        <main>
            {{ $slot }}
        </main>

        @if (Route::has('login'))
            <div class="h-14 hidden lg:block"></div>
        @endif

        @livewireScripts
    </body>
</html>
