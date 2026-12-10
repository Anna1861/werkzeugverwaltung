<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ isset($title) ? $title.' · ' : '' }}{{ config('app.name') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen" x-data="{ drawer: false }" x-on:keydown.escape.window="drawer = false">
        <a href="#inhalt" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[70] focus:rounded-control focus:bg-surface focus:px-4 focus:py-2 focus:font-medium focus:shadow-overlay">
            Zum Inhalt springen
        </a>

        @include('layouts.navigation')

        <div class="lg:pl-sidebar" x-bind:inert="drawer">
            <main id="inhalt" class="mx-auto max-w-7xl px-6 py-8 lg:px-10">
                {{ $slot }}
            </main>
        </div>

        <x-toast />
    </body>
</html>
