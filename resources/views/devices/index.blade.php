<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Geräte</h2>
            @can('create', App\Models\Device::class)
                <div class="flex gap-2">
                    <a href="{{ route('devices.labels', array_filter($filters)) }}" target="_blank" title="Etiketten für die aktuell gefilterten Geräte"
                        class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50">
                        Etiketten drucken
                    </a>
                    <a href="{{ route('devices.create') }}" class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700">
                        Neues Gerät
                    </a>
                </div>
            @endcan
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            {{-- Suche & Filter --}}
            <form method="GET" action="{{ route('devices.index') }}" class="bg-white shadow-sm rounded-lg p-4 grid gap-3 md:grid-cols-4">
                <div class="md:col-span-2">
                    <label for="search" class="sr-only">Suche</label>
                    <x-text-input id="search" name="search" type="search" class="w-full"
                        placeholder="Name, Inventar-Nr., Hersteller, Seriennr." :value="$filters['search']" />
                </div>
                <div>
                    <label for="status" class="sr-only">Status</label>
                    <select id="status" name="status" class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Alle Status</option>
                        @foreach ($statuses as $s)
                            <option value="{{ $s->value }}" @selected($filters['status'] === $s->value)>{{ $s->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="category" class="sr-only">Kategorie</label>
                    <select id="category" name="category" class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Alle Kategorien</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected($filters['category'] === $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-4 flex gap-2">
                    <x-primary-button>Filtern</x-primary-button>
                    @if ($filters['search'] !== '' || $filters['status'] || $filters['category'])
                        <a href="{{ route('devices.index') }}" class="inline-flex items-center px-4 py-2 text-sm text-gray-600 hover:text-gray-900">Zurücksetzen</a>
                    @endif
                </div>
            </form>

            @if ($devices->isEmpty())
                <div class="bg-white shadow-sm rounded-lg p-6 text-gray-600">Keine Geräte gefunden.</div>
            @else
                {{-- Mobil: Karten --}}
                <ul class="space-y-3 md:hidden">
                    @foreach ($devices as $device)
                        <li>
                            <a href="{{ route('devices.show', $device) }}" class="block bg-white shadow-sm rounded-lg p-4 active:bg-gray-50">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="text-xs font-mono text-gray-500">{{ $device->inventory_number }}</div>
                                        <div class="font-medium text-gray-900 truncate">{{ $device->name }}</div>
                                        <div class="text-sm text-gray-500">{{ $device->category->name }}</div>
                                    </div>
                                    <x-status-badge :status="$device->status" />
                                </div>
                                @if ($device->activeLoan)
                                    <div class="mt-2 text-sm text-gray-600">Bei: {{ $device->activeLoan->user->name }}</div>
                                @endif
                                @if ($device->inspectionState())
                                    <div class="mt-1 text-sm text-gray-600">Prüfung: <x-inspection-due :device="$device" /></div>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>

                {{-- Ab md: Tabelle --}}
                <div class="hidden md:block bg-white shadow-sm rounded-lg overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                            <tr>
                                <th class="px-4 py-3">Inventar-Nr.</th>
                                <th class="px-4 py-3">Bezeichnung</th>
                                <th class="px-4 py-3">Kategorie</th>
                                <th class="px-4 py-3">Lagerort</th>
                                <th class="px-4 py-3">Nächste Prüfung</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Ausgeliehen an</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($devices as $device)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 font-mono">
                                        <a href="{{ route('devices.show', $device) }}" class="text-indigo-600 hover:underline">{{ $device->inventory_number }}</a>
                                    </td>
                                    <td class="px-4 py-3">
                                        <a href="{{ route('devices.show', $device) }}" class="text-gray-900 hover:underline">{{ $device->name }}</a>
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">{{ $device->category->name }}</td>
                                    <td class="px-4 py-3 text-gray-600">{{ $device->storage_location ?? '–' }}</td>
                                    <td class="px-4 py-3"><x-inspection-due :device="$device" /></td>
                                    <td class="px-4 py-3"><x-status-badge :status="$device->status" /></td>
                                    <td class="px-4 py-3 text-gray-600">{{ $device->activeLoan?->user->name ?? '–' }}</td>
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
