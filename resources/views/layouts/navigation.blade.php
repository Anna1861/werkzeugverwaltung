@php
    $user = Auth::user();

    // Rollenabhängige Navigation; Zähler kommen aus dem View Composer ($navCounts)
    $nav = array_values(array_filter([
        ['label' => 'Übersicht', 'route' => 'dashboard', 'active' => 'dashboard', 'icon' => 'layout-dashboard', 'show' => true],
        ['label' => 'Geräte', 'route' => 'devices.index', 'active' => 'devices.*', 'icon' => 'wrench', 'show' => true],
        ['label' => 'Meine Geräte', 'route' => 'loans.mine', 'active' => 'loans.mine', 'icon' => 'briefcase', 'show' => $user->can('create', \App\Models\Loan::class)],
        ['label' => 'Lager', 'route' => 'warehouse', 'active' => 'warehouse', 'icon' => 'warehouse', 'show' => $user->hasRole(\App\Enums\UserRole::Lager, \App\Enums\UserRole::Admin), 'count' => $navCounts['warehouse'] ?? null],
        ['label' => 'Defekte', 'route' => 'defects.index', 'active' => 'defects.*', 'icon' => 'triangle-alert', 'show' => $user->can('viewAny', \App\Models\DefectReport::class), 'count' => $navCounts['defects'] ?? null],
        ['label' => 'Prüffristen', 'route' => 'inspections.index', 'active' => 'inspections.*', 'icon' => 'calendar-check', 'show' => $user->can('viewAny', \App\Models\Inspection::class)],
    ], fn (array $item) => $item['show']));
@endphp

{{-- Sidebar ab lg --}}
<aside class="fixed inset-y-0 left-0 z-30 hidden w-sidebar flex-col bg-navy lg:flex">
    <a href="{{ route('dashboard') }}" class="block px-6 pb-6 pt-7 text-white hover:text-white">
        <span class="block text-section text-white">Elektro Taunus</span>
        <span class="block text-meta text-navy-text">Werkzeugverwaltung</span>
    </a>

    <nav aria-label="Hauptnavigation" class="flex-1 overflow-y-auto px-3">
        @include('layouts.partials.nav-items', ['nav' => $nav])
    </nav>

    <div class="border-t border-white/10 p-3">
        <x-dropdown align="left" direction="up" width="w-full">
            <x-slot:trigger>
                <button type="button" class="flex w-full items-center gap-3 rounded-control px-3 py-2 text-left hover:bg-navy-hover">
                    <x-avatar :name="$user->name" dark />
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-body font-medium text-white">{{ $user->name }}</span>
                        <span class="block truncate text-meta text-navy-text">{{ $user->role->label() }}</span>
                    </span>
                    <x-icon name="chevron-up" size="16" class="text-navy-text" />
                    <span class="sr-only">Benutzermenü öffnen</span>
                </button>
            </x-slot:trigger>
            <x-slot:content>
                @include('layouts.partials.user-menu')
            </x-slot:content>
        </x-dropdown>
    </div>
</aside>

{{-- Topbar unter lg --}}
<header class="sticky top-0 z-30 flex h-14 items-center gap-3 border-b border-border bg-surface px-4 lg:hidden" x-bind:inert="drawer">
    <button type="button" x-on:click="drawer = true" aria-controls="mobil-navigation" x-bind:aria-expanded="drawer.toString()"
        class="-ml-1 rounded-control p-2 text-ink hover:bg-divider">
        <x-icon name="menu" size="20" />
        <span class="sr-only">Menü öffnen</span>
    </button>
    <a href="{{ route('dashboard') }}" class="flex-1 truncate text-card text-ink hover:text-ink">Elektro Taunus</a>
    <span class="hidden truncate text-body text-ink-secondary sm:block">{{ $user->name }}</span>
    <x-avatar :name="$user->name" />
</header>

{{-- Drawer unter lg --}}
<div id="mobil-navigation" class="fixed inset-0 z-40 lg:hidden" x-show="drawer" x-cloak role="dialog" aria-modal="true" aria-label="Navigation"
    x-effect="drawer && $nextTick(() => $refs.drawerClose.focus())">
    <div class="absolute inset-0 bg-navy/50" x-on:click="drawer = false" x-show="drawer"
        x-transition:enter="duration-150" x-transition:enter-start="opacity-0" x-transition:leave="duration-100" x-transition:leave-end="opacity-0"></div>

    <div class="absolute inset-y-0 left-0 flex w-sidebar max-w-[85vw] flex-col bg-navy shadow-overlay" x-show="drawer"
        x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="-translate-x-full"
        x-transition:leave="transition duration-150 ease-in" x-transition:leave-end="-translate-x-full">
        <div class="flex items-start justify-between px-6 pb-6 pt-5">
            <div>
                <span class="block text-section text-white">Elektro Taunus</span>
                <span class="block text-meta text-navy-text">Werkzeugverwaltung</span>
            </div>
            <button type="button" x-ref="drawerClose" x-on:click="drawer = false" class="-mr-2 rounded-control p-2 text-navy-text hover:bg-navy-hover hover:text-white">
                <x-icon name="x" size="20" />
                <span class="sr-only">Menü schließen</span>
            </button>
        </div>

        <nav aria-label="Mobilnavigation" class="flex-1 overflow-y-auto px-3">
            @include('layouts.partials.nav-items', ['nav' => $nav])
        </nav>

        <div class="border-t border-white/10 p-3">
            <div class="flex items-center gap-3 px-3 py-2">
                <x-avatar :name="$user->name" dark />
                <span class="min-w-0">
                    <span class="block truncate text-body font-medium text-white">{{ $user->name }}</span>
                    <span class="block truncate text-meta text-navy-text">{{ $user->role->label() }}</span>
                </span>
            </div>
            <a href="{{ route('profile.edit') }}" class="flex min-h-10 items-center gap-3 rounded-control px-3 text-body text-navy-text hover:bg-navy-hover hover:text-white">
                <x-icon name="user" size="18" /> Profil
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex min-h-10 w-full items-center gap-3 rounded-control px-3 text-left text-body text-navy-text hover:bg-navy-hover hover:text-white">
                    <x-icon name="log-out" size="18" /> Abmelden
                </button>
            </form>
        </div>
    </div>
</div>
