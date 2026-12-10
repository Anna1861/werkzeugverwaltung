<x-app-layout>
    <x-slot:title>Prüffristen</x-slot:title>

    <x-page-header title="Prüffristen" subtitle="Prüfpflichtige Geräte nach DGUV V3, sortiert nach Fälligkeit." />

    <nav class="mb-6 -mx-1 overflow-x-auto px-1 pb-1" aria-label="Fristen filtern">
        <div class="inline-flex gap-1 rounded-control bg-divider p-1">
            @foreach ($tabs as $key => $label)
                <x-chip :href="route('inspections.index', ['tab' => $key])" :active="$tab === $key" :count="$counts[$key]"
                    :tone="match ($key) { 'ueberfaellig' => 'danger', 'bald' => 'warning', default => null }">{{ $label }}</x-chip>
            @endforeach
        </div>
    </nav>

    <x-panel :padded="false">
        @if ($devices->isEmpty())
            <x-empty-state icon="calendar-check" title="Keine Geräte in dieser Ansicht" text="Für diesen Zeitraum ist keine Prüfung fällig.">
                @if ($tab !== 'alle')
                    <x-slot:action><x-button variant="secondary" :href="route('inspections.index', ['tab' => 'alle'])">Alle prüfpflichtigen Geräte anzeigen</x-button></x-slot:action>
                @endif
            </x-empty-state>
        @else
            {{-- Mobil: Liste --}}
            <ul class="divide-y divide-divider md:hidden">
                @foreach ($devices as $device)
                    <li class="space-y-2 px-5 py-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('devices.show', $device) }}" class="text-body font-semibold tabular-nums">{{ $device->inventory_number }}</a>
                                <div class="font-medium text-ink">{{ $device->name }}</div>
                            </div>
                            <x-due-date :device="$device" class="justify-end text-meta" />
                        </div>
                        <div class="text-meta text-ink-secondary">Aktuell bei: {{ $device->activeLoan?->user->name ?? 'Lager' }}</div>
                        <x-button variant="secondary" class="w-full" icon="shield-check" :href="route('devices.show', $device).'#pruefung'">Prüfung erfassen</x-button>
                    </li>
                @endforeach
            </ul>

            {{-- Ab md: Tabelle --}}
            <table class="hidden w-full text-body md:table">
                <thead class="border-b border-border text-left text-meta text-ink-secondary">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-medium">Inventarnr.</th>
                        <th scope="col" class="px-5 py-3 font-medium">Gerät</th>
                        <th scope="col" class="px-5 py-3 font-medium">Fällig am</th>
                        <th scope="col" class="hidden px-5 py-3 font-medium xl:table-cell">Letzte Prüfung</th>
                        <th scope="col" class="hidden px-5 py-3 font-medium lg:table-cell">Aktuell bei</th>
                        <th scope="col" class="px-5 py-3"><span class="sr-only">Aktion</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-divider">
                    @foreach ($devices as $device)
                        <tr class="h-16 hover:bg-divider">
                            <td class="whitespace-nowrap px-5 py-3">
                                <a href="{{ route('devices.show', $device) }}" class="font-semibold tabular-nums">{{ $device->inventory_number }}</a>
                            </td>
                            <td class="px-5 py-3">
                                <div class="font-medium text-ink">{{ $device->name }}</div>
                                <div class="text-meta text-ink-secondary">{{ $device->category->name }}</div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3"><x-due-date :device="$device" /></td>
                            <td class="hidden whitespace-nowrap px-5 py-3 xl:table-cell">
                                @if ($device->latestInspection)
                                    <span class="tabular-nums">{{ $device->latestInspection->inspected_at->format('d.m.Y') }}</span>
                                    <x-status-pill :status="$device->latestInspection->result" class="ms-1" />
                                @else
                                    <span class="text-ink-muted">–</span>
                                @endif
                            </td>
                            <td class="hidden px-5 py-3 lg:table-cell">
                                @if ($device->activeLoan)
                                    <span class="flex items-center gap-2">
                                        <x-avatar :name="$device->activeLoan->user->name" size="sm" />
                                        <span>
                                            {{ $device->activeLoan->user->name }}
                                            <span class="block text-meta text-ink-secondary">{{ $device->activeLoan->status->label() }}</span>
                                        </span>
                                    </span>
                                @else
                                    <span class="text-ink-secondary">Lager</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right">
                                <x-button variant="secondary" size="sm" icon="shield-check" :href="route('devices.show', $device).'#pruefung'">Prüfung erfassen</x-button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-panel>

    <div class="mt-6">{{ $devices->links() }}</div>
</x-app-layout>
