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
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-mist px-4">
            <div class="flex flex-col items-center">
                <a href="/" aria-label="{{ config('app.name', 'Dolphin Wave') }}">
                    <x-application-logo class="w-40 h-auto" />
                </a>
                <p class="mt-3 text-sm text-blue-grey">Technology that makes sense for your business.</p>
            </div>

            <div class="w-full sm:max-w-md mt-6 px-6 py-6 bg-white border border-aqua-pale shadow-card overflow-hidden sm:rounded-xl">
                {{ $slot }}
            </div>
        </div>
        @livewireScripts
    </body>
</html>
