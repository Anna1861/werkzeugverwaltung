@php
    $hasFilter = $filters['search'] !== '' || $filters['status'] || $filters['category'];
    $chipQuery = array_filter(['search' => $filters['search'], 'category' => $filters['category']]);
    $chips = [
        '' => 'Alle',
        App\Enums\DeviceStatus::Verfuegbar->value => App\Enums\DeviceStatus::Verfuegbar->label(),
        App\Enums\DeviceStatus::Ausgeliehen->value => App\Enums\DeviceStatus::Ausgeliehen->label(),
        App\Enums\DeviceStatus::Defekt->value => App\Enums\DeviceStatus::Defekt->label(),
        App\Enums\DeviceStatus::InPruefung->value => App\Enums\DeviceStatus::InPruefung->label(),
    ];
@endphp

<x-app-layout>
    <x-slot:title>Geräte</x-slot:title>

    <x-page-header title="Geräte" :subtitle="$devices->total().' '.($devices->total() === 1 ? 'Gerät' : 'Geräte')">
        @can('create', App\Models\Device::class)
            <x-slot:actions>
                <x-button variant="secondary" icon="printer" :href="route('devices.labels', array_filter($filters))" target="_blank"
                    title="Etiketten für die aktuell gefilterten Geräte">Etiketten drucken</x-button>
                <x-button icon="plus" :href="route('devices.create')">Gerät anlegen</x-button>
            </x-slot:actions>
        @endcan
    </x-page-header>

    {{-- Filterleiste --}}
    <x-panel class="mb-6">
        <form method="GET" action="{{ route('devices.index') }}" role="search"
            class="grid gap-3 md:grid-cols-[minmax(0,1fr)_14rem_auto] md:items-center">
            @if ($filters['status'])
                <input type="hidden" name="status" value="{{ $filters['status'] }}">
            @endif
            <div>
                <x-label for="search" value="Suche" class="sr-only" />
                <x-input id="search" name="search" type="search" icon="search" :value="$filters['search']"
                    placeholder="Name, Inventarnummer, Hersteller oder Seriennummer" />
            </div>
            <div>
                <x-label for="category" value="Kategorie" class="sr-only" />
                <x-select id="category" name="category" x-data x-on:change="$el.form.requestSubmit()">
                    <option value="">Alle Kategorien</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($filters['category'] === $category->id)>{{ $category->name }}</option>
                    @endforeach
                </x-select>
            </div>
            <div class="flex items-center gap-2">
                <x-button variant="secondary" class="flex-1 md:flex-none">Suchen</x-button>
                @if ($hasFilter)
                    <x-button variant="ghost" :href="route('devices.index')">Zurücksetzen</x-button>
                @endif
            </div>
        </form>

        <nav aria-label="Nach Status filtern" class="mt-4 -mx-1 overflow-x-auto px-1 pb-1">
            <div class="inline-flex gap-1 rounded-control bg-divider p-1">
                @foreach ($chips as $value => $label)
                    <x-chip :href="route('devices.index', $chipQuery + array_filter(['status' => $value]))"
                        :active="($filters['status'] ?? '') === $value"
                        :count="$value === '' ? $statusCounts->sum() : ($statusCounts[$value] ?? 0)">{{ $label }}</x-chip>
                @endforeach
            </div>
        </nav>
    </x-panel>

    <x-panel :padded="false">
        @if ($devices->isEmpty())
            @if ($hasFilter)
                <x-empty-state icon="search-x" title="Keine Geräte gefunden" text="Zu Suche und Filter passt kein Gerät.">
                    <x-slot:action>
                        <x-button variant="secondary" :href="route('devices.index')">Filter zurücksetzen</x-button>
                    </x-slot:action>
                </x-empty-state>
            @else
                <x-empty-state icon="wrench" title="Noch keine Geräte" text="Im Bestand ist noch kein Gerät erfasst.">
                    @can('create', App\Models\Device::class)
                        <x-slot:action>
                            <x-button icon="plus" :href="route('devices.create')">Gerät anlegen</x-button>
                        </x-slot:action>
                    @endcan
                </x-empty-state>
            @endif
        @else
            {{-- Mobil: Zeilenliste --}}
            <ul class="divide-y divide-divider md:hidden">
                @foreach ($devices as $device)
                    <li>
                        <a href="{{ route('devices.show', $device) }}" class="block px-5 py-3 text-ink hover:bg-divider hover:text-ink">
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-body font-semibold tabular-nums text-primary">{{ $device->inventory_number }}</span>
                                <x-status-pill :status="$device->status" />
                            </div>
                            <div class="mt-0.5 font-medium">{{ $device->name }}</div>
                            @if ($device->activeLoan)
                                <div class="text-meta text-ink-secondary">Bei {{ $device->activeLoan->user->name }}</div>
                            @endif
                            @if (in_array($device->inspectionState(), ['overdue', 'due_soon'], true))
                                <div class="mt-1 flex items-center gap-2 text-meta text-ink-secondary">Prüfung <x-due-date :device="$device" /></div>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>

            {{-- Ab md: Tabelle, Spalten gestaffelt (lg, xl) --}}
            <table class="hidden w-full text-body md:table">
                <thead class="border-b border-border text-left text-meta text-ink-secondary">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-medium">Inventarnr.</th>
                        <th scope="col" class="px-5 py-3 font-medium">Gerät</th>
                        <th scope="col" class="hidden px-5 py-3 font-medium xl:table-cell">Lagerort / Aktuell bei</th>
                        <th scope="col" class="hidden px-5 py-3 font-medium lg:table-cell">Nächste Prüfung</th>
                        <th scope="col" class="px-5 py-3 text-right font-medium">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-divider">
                    @foreach ($devices as $device)
                        <tr class="relative h-16 hover:bg-divider">
                            <td class="whitespace-nowrap px-5 py-3">
                                {{-- Link-Overlay macht die ganze Zeile klickbar --}}
                                <a href="{{ route('devices.show', $device) }}" class="font-semibold tabular-nums after:absolute after:inset-0 after:content-['']">{{ $device->inventory_number }}</a>
                            </td>
                            <td class="px-5 py-3">
                                <div class="font-medium text-ink">{{ $device->name }}</div>
                                <div class="text-meta text-ink-secondary">
                                    {{ collect([$device->manufacturer, $device->category->name])->filter()->join(' · ') }}
                                </div>
                            </td>
                            <td class="hidden px-5 py-3 xl:table-cell">
                                @if ($device->activeLoan)
                                    <span class="flex items-center gap-2">
                                        <x-avatar :name="$device->activeLoan->user->name" size="sm" />
                                        <span class="truncate">{{ $device->activeLoan->user->name }}</span>
                                    </span>
                                @else
                                    <span class="text-ink-secondary">{{ $device->storage_location ?? '–' }}</span>
                                @endif
                            </td>
                            <td class="hidden whitespace-nowrap px-5 py-3 lg:table-cell"><x-due-date :device="$device" /></td>
                            <td class="px-5 py-3 text-right"><x-status-pill :status="$device->status" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-panel>

    <div class="mt-6">{{ $devices->links() }}</div>
</x-app-layout>
