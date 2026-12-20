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
    <body class="font-sans text-navy antialiased">
        <div class="min-h-screen bg-mist">
            @include('layouts.navigation')

            <!-- Page Heading (slot from Blade, or title from Livewire) -->
            @if(isset($header))
                <header class="bg-aqua-pale">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @elseif(isset($title))
                <header class="bg-aqua-pale">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        <h2 class="font-semibold text-xl text-navy leading-tight">
                            {{ $title }}
                        </h2>
                    </div>
                </header>
            @endif

            <!-- Page Content -->
            <main class="py-8">
                <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                    {{ $slot }}
                </div>
            </main>

            <footer class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-8">
                <p class="text-xs text-blue-grey">Dolphin Wave · Technology that makes sense for your business.</p>
            </footer>
        </div>
        @livewireScripts
    </body>
</html>
