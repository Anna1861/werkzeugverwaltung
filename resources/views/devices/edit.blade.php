<x-app-layout>
    <x-slot:title>{{ $device->inventory_number }} bearbeiten</x-slot:title>

    <x-page-header title="Gerät bearbeiten" :subtitle="$device->name">
        <x-slot:breadcrumb>
            <ol class="flex items-center gap-1.5">
                <li><a href="{{ route('devices.index') }}" class="text-ink-secondary hover:text-primary">Geräte</a></li>
                <li aria-hidden="true"><x-icon name="chevron-right" size="14" class="text-ink-muted" /></li>
                <li><a href="{{ route('devices.show', $device) }}" class="tabular-nums text-ink-secondary hover:text-primary">{{ $device->inventory_number }}</a></li>
                <li aria-hidden="true"><x-icon name="chevron-right" size="14" class="text-ink-muted" /></li>
                <li aria-current="page" class="text-ink">Bearbeiten</li>
            </ol>
        </x-slot:breadcrumb>
    </x-page-header>

    <form method="POST" action="{{ route('devices.update', $device) }}" class="max-w-3xl">
        @method('PUT')
        @include('devices._form')
    </form>
</x-app-layout>
