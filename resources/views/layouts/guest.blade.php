<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-surface">
        <div class="flex min-h-screen">
            {{-- Linke Fläche ab lg --}}
            <aside class="hidden w-[44%] max-w-xl flex-col justify-between bg-navy p-12 lg:flex">
                <div>
                    <div class="text-section text-white">Elektro Taunus</div>
                    <div class="text-meta text-navy-text">Werkzeugverwaltung</div>
                </div>
                <div>
                    <p class="max-w-sm text-[20px] font-medium leading-snug text-white">
                        Werkzeuge und Messgeräte ausleihen, zurückgeben und fristgerecht prüfen.
                    </p>
                    <p class="mt-3 text-meta text-navy-text">Elektro Taunus GmbH</p>
                </div>
            </aside>

            <main class="flex flex-1 items-start justify-center px-6 py-12 sm:items-center">
                <div class="w-full max-w-sm">
                    <div class="mb-8 lg:hidden">
                        <div class="text-section text-ink">Elektro Taunus</div>
                        <div class="text-meta text-ink-secondary">Werkzeugverwaltung</div>
                    </div>

                    {{ $slot }}
                </div>
            </main>
        </div>
    </body>
</html>
