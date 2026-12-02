<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="text-sm font-mono text-gray-500">{{ $device->inventory_number }}</div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $device->name }}</h2>
            </div>
            <div class="flex gap-2">
                @can('update', $device)
                    <a href="{{ route('devices.edit', $device) }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50">
                        Bearbeiten
                    </a>
                @endcan
                @can('delete', $device)
                    <form method="POST" action="{{ route('devices.destroy', $device) }}"
                        onsubmit="return confirm('Gerät {{ $device->inventory_number }} wirklich löschen?');">
                        @csrf
                        @method('DELETE')
                        <x-danger-button>Löschen</x-danger-button>
                    </form>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid gap-6 lg:grid-cols-3">
            {{-- Stammdaten --}}
            <section class="bg-white shadow-sm rounded-lg p-6 lg:col-span-2">
                <h3 class="font-semibold text-gray-900 mb-4">Stammdaten</h3>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
                    <div><dt class="text-gray-500">Kategorie</dt><dd class="text-gray-900">{{ $device->category->name }}</dd></div>
                    <div><dt class="text-gray-500">Hersteller</dt><dd class="text-gray-900">{{ $device->manufacturer ?? '–' }}</dd></div>
                    <div><dt class="text-gray-500">Modell</dt><dd class="text-gray-900">{{ $device->model ?? '–' }}</dd></div>
                    <div><dt class="text-gray-500">Seriennummer</dt><dd class="text-gray-900 font-mono">{{ $device->serial_number ?? '–' }}</dd></div>
                    <div><dt class="text-gray-500">Lagerort</dt><dd class="text-gray-900">{{ $device->storage_location ?? '–' }}</dd></div>
                    @if ($device->notes)
                        <div class="sm:col-span-2"><dt class="text-gray-500">Notizen</dt><dd class="text-gray-900 whitespace-pre-line">{{ $device->notes }}</dd></div>
                    @endif
                </dl>
            </section>

            {{-- Status & Prüfung --}}
            <section class="bg-white shadow-sm rounded-lg p-6 space-y-4 text-sm">
                <div>
                    <div class="text-gray-500 mb-1">Status</div>
                    <x-status-badge :status="$device->status" />
                </div>
                <div>
                    <div class="text-gray-500">Aktueller Ausleiher</div>
                    @if ($device->activeLoan)
                        <div class="text-gray-900">{{ $device->activeLoan->user->name }}</div>
                        <div class="text-gray-500">{{ $device->activeLoan->status->label() }}@if ($device->activeLoan->purpose) · {{ $device->activeLoan->purpose }}@endif</div>
                    @else
                        <div class="text-gray-900">–</div>
                    @endif
                </div>
                <div>
                    <div class="text-gray-500">Nächste Prüfung</div>
                    @if ($device->requires_inspection && $device->next_inspection_due)
                        @php($overdue = $device->next_inspection_due->lt(today()))
                        <div class="{{ $overdue ? 'text-red-700 font-semibold' : 'text-gray-900' }}">
                            {{ $device->next_inspection_due->format('d.m.Y') }}
                            @if ($overdue) <span class="ms-1 rounded bg-red-100 px-1.5 py-0.5 text-xs">überfällig</span> @endif
                        </div>
                        <div class="text-gray-500">Intervall: {{ $device->inspection_interval_months }} Monate</div>
                    @else
                        <div class="text-gray-900">Nicht prüfpflichtig</div>
                    @endif
                </div>
            </section>

            {{-- Ausleih-Historie --}}
            <section class="bg-white shadow-sm rounded-lg p-6 lg:col-span-3">
                <h3 class="font-semibold text-gray-900 mb-4">Ausleih-Historie</h3>
                @if ($loans->isEmpty())
                    <p class="text-sm text-gray-600">Noch keine Ausleihen.</p>
                @else
                    <ul class="divide-y divide-gray-100 text-sm">
                        @foreach ($loans as $loan)
                            <li class="py-2 flex flex-wrap justify-between gap-2">
                                <span class="text-gray-900">{{ $loan->user->name }}@if ($loan->purpose) <span class="text-gray-500">· {{ $loan->purpose }}</span>@endif</span>
                                <span class="text-gray-500">
                                    {{ $loan->status->label() }} ·
                                    {{ $loan->requested_at->format('d.m.Y') }}@if ($loan->returned_at) – {{ $loan->returned_at->format('d.m.Y') }}@endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
