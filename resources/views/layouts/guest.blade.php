<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Biocor') }}</title>

        <!-- Scripts -->
        @vite(['resources/css/panel/panel.css', 'resources/js/panel/panel.js'])
    </head>
    <body class="font-sans antialiased panel">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0" style="background: var(--green-900);">
            <div class="text-center">
                <a href="/" wire:navigate class="text-2xl font-bold" style="color: var(--paper);">Biocor</a>
            </div>

            <div class="w-full sm:max-w-md mt-6 px-6 py-6 panel-card">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
