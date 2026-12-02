<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Übersicht</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <p class="text-gray-700">Hallo {{ Auth::user()->name }} <span class="text-gray-500">({{ Auth::user()->role->label() }})</span></p>

            {{-- Monteur --}}
            @if ($mine)
                <section class="space-y-4">
                    <form method="GET" action="{{ route('devices.index') }}" class="flex gap-2" role="search">
                        <label for="quick-search" class="sr-only">Gerät suchen</label>
                        <x-text-input id="quick-search" name="search" type="search" class="flex-1 text-base min-h-12"
                            placeholder="Gerät suchen (Name, Inventar-Nr. …)" />
                        <x-action-button>Suchen</x-action-button>
                    </form>

                    <div class="bg-white shadow-sm rounded-lg p-5">
                        <div class="flex items-center justify-between mb-3">
                            <h3 class="font-semibold text-gray-900">Meine Ausleihen &amp; Anfragen</h3>
                            <a href="{{ route('loans.mine') }}" class="text-sm text-indigo-600 hover:underline">Alle anzeigen</a>
                        </div>
                        @forelse ($mine['loans'] as $loan)
                            <a href="{{ route('devices.show', $loan->device) }}" class="flex items-center justify-between gap-3 py-3 border-t border-gray-100 first-of-type:border-0">
                                <div class="min-w-0">
                                    <div class="text-xs font-mono text-gray-500">{{ $loan->device->inventory_number }}</div>
                                    <div class="text-gray-900 truncate">{{ $loan->device->name }}</div>
                                </div>
                                <span @class([
                                    'rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap',
                                    'bg-yellow-100 text-yellow-800' => $loan->status === App\Enums\LoanStatus::Angefragt,
                                    'bg-blue-100 text-blue-800' => $loan->status === App\Enums\LoanStatus::Ausgegeben,
                                ])>
                                    {{ $loan->return_requested_at ? 'Rückgabe gemeldet' : $loan->status->label() }}
                                </span>
                            </a>
                        @empty
                            <p class="text-sm text-gray-600">Keine aktiven Ausleihen oder Anfragen.</p>
                        @endforelse
                    </div>
                </section>
            @endif

            {{-- Lager --}}
            @if ($warehouse)
                <section>
                    <h3 class="font-semibold text-gray-900 mb-3">Lager</h3>
                    <div class="grid gap-4 grid-cols-1 sm:grid-cols-3">
                        <x-stat-tile :href="route('warehouse').'#anfragen'" label="Offene Anfragen" :value="$warehouse['requested']"
                            :tone="$warehouse['requested'] > 0 ? 'yellow' : 'gray'" />
                        <x-stat-tile :href="route('warehouse').'#ausgeliehen'" label="Rückgaben gemeldet" :value="$warehouse['returnRequested']"
                            :tone="$warehouse['returnRequested'] > 0 ? 'blue' : 'gray'" />
                        <x-stat-tile :href="route('warehouse').'#ausgeliehen'" label="Geräte ausgegeben" :value="$warehouse['issued']" />
                    </div>
                </section>
            @endif

            {{-- Prüftechnik / Admin --}}
            @if ($stats)
                <section class="space-y-6">
                    <div>
                        <h3 class="font-semibold text-gray-900 mb-3">Prüfungen &amp; Defekte</h3>
                        <div class="grid gap-4 grid-cols-2 lg:grid-cols-4">
                            <x-stat-tile :href="route('inspections.index', ['tab' => 'ueberfaellig'])" label="Prüfungen überfällig"
                                :value="$stats['inspectionsOverdue']" :tone="$stats['inspectionsOverdue'] > 0 ? 'red' : 'gray'" />
                            <x-stat-tile :href="route('inspections.index', ['tab' => 'bald'])" label="Prüfungen fällig in 30 Tagen"
                                :value="$stats['inspectionsSoon']" :tone="$stats['inspectionsSoon'] > 0 ? 'orange' : 'gray'" />
                            @foreach ($stats['defects'] as $row)
                                <x-stat-tile :href="route('defects.index', ['status' => $row['status']->value])"
                                    :label="'Defekte: '.$row['status']->label()" :value="$row['count']"
                                    :tone="$row['count'] > 0 ? 'red' : 'gray'" />
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <h3 class="font-semibold text-gray-900 mb-3">Geräte nach Status</h3>
                        <div class="grid gap-4 grid-cols-2 sm:grid-cols-3 lg:grid-cols-5">
                            @foreach ($stats['byStatus'] as $row)
                                <x-stat-tile :href="route('devices.index', ['status' => $row['status']->value])"
                                    :label="$row['status']->label()" :value="$row['count']"
                                    :tone="match ($row['status']) {
                                        App\Enums\DeviceStatus::Verfuegbar => 'green',
                                        App\Enums\DeviceStatus::Ausgeliehen => 'blue',
                                        App\Enums\DeviceStatus::Defekt => 'red',
                                        App\Enums\DeviceStatus::InPruefung => 'yellow',
                                        default => 'gray',
                                    }" />
                            @endforeach
                        </div>
                    </div>

                    <div class="grid gap-6 lg:grid-cols-2">
                        <div class="bg-white shadow-sm rounded-lg p-5">
                            <h3 class="font-semibold text-gray-900 mb-4">Geräte je Kategorie</h3>
                            @php($maxCategory = $stats['byCategory']->max('devices_count'))
                            <ul class="space-y-3">
                                @foreach ($stats['byCategory'] as $category)
                                    <x-bar-row :label="$category->name" :value="$category->devices_count" :max="$maxCategory"
                                        :href="route('devices.index', ['category' => $category->id])" />
                                @endforeach
                            </ul>
                        </div>

                        <div class="bg-white shadow-sm rounded-lg p-5">
                            <h3 class="font-semibold text-gray-900 mb-4">Top 5 meistausgeliehene Geräte</h3>
                            @if ($stats['topLoaned']->isEmpty())
                                <p class="text-sm text-gray-600">Noch keine Ausleihen.</p>
                            @else
                                @php($maxLoans = $stats['topLoaned']->max('loans_count'))
                                <ol class="space-y-3">
                                    @foreach ($stats['topLoaned'] as $device)
                                        <x-bar-row :label="$device->name" :sublabel="$device->inventory_number"
                                            :value="$device->loans_count" :max="$maxLoans" :href="route('devices.show', $device)" />
                                    @endforeach
                                </ol>
                            @endif
                        </div>
                    </div>
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
