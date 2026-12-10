<x-app-layout>
    <x-slot:title>Gerät anlegen</x-slot:title>

    <x-page-header title="Gerät anlegen" subtitle="Felder mit * sind Pflichtfelder.">
        <x-slot:breadcrumb>
            <ol class="flex items-center gap-1.5">
                <li><a href="{{ route('devices.index') }}" class="text-ink-secondary hover:text-primary">Geräte</a></li>
                <li aria-hidden="true"><x-icon name="chevron-right" size="14" class="text-ink-muted" /></li>
                <li aria-current="page" class="text-ink">Neues Gerät</li>
            </ol>
        </x-slot:breadcrumb>
    </x-page-header>

    <form method="POST" action="{{ route('devices.store') }}" class="max-w-3xl">
        @include('devices._form')
    </form>
</x-app-layout>
