<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Prüffristen</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <nav class="flex flex-wrap gap-2" aria-label="Fristfilter">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('inspections.index', ['tab' => $key]) }}"
                        @class([
                            'inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-medium border',
                            'bg-gray-800 text-white border-gray-800' => $tab === $key,
                            'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' => $tab !== $key,
                        ])
                        @if ($tab === $key) aria-current="page" @endif>
                        {{ $label }}
                        <span @class([
                            'rounded-full px-2 text-xs',
                            'bg-white/20' => $tab === $key,
                            'bg-red-100 text-red-800' => $tab !== $key && $key === 'ueberfaellig' && $counts[$key] > 0,
                            'bg-orange-100 text-orange-800' => $tab !== $key && $key === 'bald' && $counts[$key] > 0,
                            'bg-gray-100' => $tab !== $key && ($key === 'alle' || $counts[$key] === 0),
                        ])>{{ $counts[$key] }}</span>
                    </a>
                @endforeach
            </nav>

            @if ($devices->isEmpty())
                <div class="bg-white shadow-sm rounded-lg p-6 text-gray-600">Keine Geräte in dieser Ansicht.</div>
            @else
                {{-- Mobil: Karten --}}
                <ul class="space-y-3 md:hidden">
                    @foreach ($devices as $device)
                        <li class="bg-white shadow-sm rounded-lg p-4 space-y-2">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="text-xs font-mono text-gray-500">{{ $device->inventory_number }}</div>
                                    <div class="font-medium text-gray-900 truncate">{{ $device->name }}</div>
                                </div>
                                <x-inspection-due :device="$device" />
                            </div>
                            <div class="text-sm text-gray-600">
                                Aktuell bei: {{ $device->activeLoan?->user->name ?? 'Lager' }}
                            </div>
                            <a href="{{ route('devices.show', $device) }}#pruefung" class="inline-flex min-h-12 w-full items-center justify-center rounded-lg bg-indigo-600 px-5 py-3 font-semibold text-white">
                                Prüfung erfassen
                            </a>
                        </li>
                    @endforeach
                </ul>

                {{-- Ab md: Tabelle --}}
                <div class="hidden md:block bg-white shadow-sm rounded-lg overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-4 py-3">Fällig am</th>
                                <th class="px-4 py-3">Inventar-Nr.</th>
                                <th class="px-4 py-3">Bezeichnung</th>
                                <th class="px-4 py-3">Letzte Prüfung</th>
                                <th class="px-4 py-3">Aktuell bei</th>
                                <th class="px-4 py-3"><span class="sr-only">Aktion</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($devices as $device)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3"><x-inspection-due :device="$device" /></td>
                                    <td class="px-4 py-3 font-mono">
                                        <a href="{{ route('devices.show', $device) }}" class="text-indigo-600 hover:underline">{{ $device->inventory_number }}</a>
                                    </td>
                                    <td class="px-4 py-3 text-gray-900">
                                        {{ $device->name }}
                                        <div class="text-xs text-gray-500">{{ $device->category->name }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">
                                        @if ($device->latestInspection)
                                            {{ $device->latestInspection->inspected_at->format('d.m.Y') }}
                                            <x-status-badge :status="$device->latestInspection->result" class="ms-1" />
                                        @else
                                            –
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">
                                        @if ($device->activeLoan)
                                            {{ $device->activeLoan->user->name }}
                                            <div class="text-xs text-gray-500">{{ $device->activeLoan->status->label() }}</div>
                                        @else
                                            Lager
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('devices.show', $device) }}#pruefung" class="inline-flex items-center rounded-md bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700 whitespace-nowrap">
                                            Prüfung erfassen
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div>{{ $devices->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
