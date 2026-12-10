{{--
    Eigenständiges Layout für Fehlerseiten: keine Navigation/DB-Abfragen,
    damit die Seite auch bei Datenbank- oder Session-Problemen rendert.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">
        <title>@yield('code') – @yield('title') · {{ config('app.name') }}</title>
        @vite(['resources/css/app.css'])
    </head>
    <body class="flex min-h-screen flex-col">
        <header class="flex h-14 items-center bg-navy px-6">
            <span class="text-card text-white">Elektro Taunus</span>
        </header>

        <main class="flex flex-1 items-center justify-center px-6 py-12">
            <div class="w-full max-w-md text-center">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-divider text-ink-secondary">
                    <x-icon :name="trim($__env->yieldContent('icon', 'circle-alert'))" size="26" />
                </span>
                <div class="mt-5 text-meta tabular-nums text-ink-muted">Fehler @yield('code')</div>
                <h1 class="mt-1 text-title text-ink">@yield('title')</h1>
                <p class="mt-2 text-body text-ink-secondary">@yield('message')</p>

                <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                    @section('actions')
                        <x-button :href="url('/dashboard')">Zur Übersicht</x-button>
                        <x-button variant="secondary" href="javascript:history.back()">Zurück</x-button>
                    @show
                </div>
            </div>
        </main>
    </body>
</html>
