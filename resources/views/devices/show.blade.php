<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="text-sm font-mono text-gray-500">{{ $device->inventory_number }}</div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $device->name }}</h2>
            </div>
            <div class="flex gap-2">
                @can('create', App\Models\Device::class)
                    <a href="{{ route('devices.labels', ['ids' => [$device->id]]) }}" target="_blank" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50">
                        Etikett drucken
                    </a>
                @endcan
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
                @php($activeLoan = $device->activeLoan)
                @if ($activeLoan)
                    <div class="rounded-md bg-blue-50 p-3 text-blue-900">
                        @if ($activeLoan->status === App\Enums\LoanStatus::Angefragt)
                            Angefragt von <strong>{{ $activeLoan->user->name }}</strong> am {{ $activeLoan->requested_at->format('d.m.Y') }}
                        @else
                            Ausgeliehen an <strong>{{ $activeLoan->user->name }}</strong> seit {{ $activeLoan->issued_at->format('d.m.Y') }}
                            @if ($activeLoan->return_requested_at)
                                <div class="mt-1 text-blue-700">Rückgabe gemeldet am {{ $activeLoan->return_requested_at->format('d.m.Y') }}</div>
                            @endif
                        @endif
                        @if ($activeLoan->purpose)
                            <div class="text-blue-700">Baustelle / Zweck: {{ $activeLoan->purpose }}</div>
                        @endif
                    </div>

                    @if ($activeLoan->status === App\Enums\LoanStatus::Ausgegeben && ! $activeLoan->return_requested_at)
                        @can('requestReturn', $activeLoan)
                            <form method="POST" action="{{ route('loans.request-return', $activeLoan) }}">
                                @csrf
                                <x-action-button class="w-full">Rückgabe melden</x-action-button>
                            </form>
                        @endcan
                    @endif
                @elseif ($device->status === App\Enums\DeviceStatus::Verfuegbar)
                    @can('create', App\Models\Loan::class)
                        <form method="POST" action="{{ route('loans.store', $device) }}" class="space-y-3">
                            @csrf
                            <x-inspection-warning :device="$device" />
                            <div>
                                <x-input-label for="purpose" value="Baustelle / Zweck (optional)" />
                                <x-text-input id="purpose" name="purpose" class="mt-1 block w-full text-base" :value="old('purpose')" maxlength="255" />
                                <x-input-error class="mt-1" :messages="$errors->get('purpose')" />
                            </div>
                            <x-action-button class="w-full">Ausleihen</x-action-button>
                        </form>
                    @endcan
                @endif
                <div>
                    <div class="text-gray-500">Nächste Prüfung</div>
                    @if ($device->inspectionState())
                        <x-inspection-due :device="$device" />
                        <div class="text-gray-500">Intervall: {{ $device->inspection_interval_months }} Monate</div>
                    @else
                        <div class="text-gray-900">Nicht prüfpflichtig</div>
                    @endif
                </div>

                @can('create', App\Models\DefectReport::class)
                    <details class="border-t border-gray-100 pt-4" @if ($errors->defect->any()) open @endif>
                        <summary class="cursor-pointer select-none font-medium text-red-700">Defekt melden</summary>
                        <form method="POST" action="{{ route('defects.store', $device) }}" class="mt-3 space-y-3">
                            @csrf
                            <div>
                                <x-input-label for="description" value="Was ist defekt?" />
                                <textarea id="description" name="description" rows="3" required minlength="5" maxlength="2000"
                                    class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-base focus:border-red-500 focus:ring-red-500">{{ old('description') }}</textarea>
                                <x-input-error class="mt-1" :messages="$errors->defect->get('description')" />
                            </div>
                            <x-action-button variant="danger" class="w-full">Defekt melden</x-action-button>
                        </form>
                    </details>
                @endcan

                <div class="border-t border-gray-100 pt-4 flex flex-col items-center gap-1">
                    <div class="w-40 h-40 [&>svg]:w-full [&>svg]:h-full" role="img" aria-label="QR-Code für {{ $device->inventory_number }}">{!! $qrSvg !!}</div>
                    <div class="font-mono text-xs text-gray-500">{{ $device->inventory_number }}</div>
                </div>
            </section>

            @include('devices._inspections')

            {{-- Defektmeldungen --}}
            <section class="bg-white shadow-sm rounded-lg p-6 lg:col-span-3">
                <h3 class="font-semibold text-gray-900 mb-4">Defektmeldungen</h3>
                @if ($defects->isEmpty())
                    <p class="text-sm text-gray-600">Keine Defektmeldungen.</p>
                @else
                    <ul class="divide-y divide-gray-100 text-sm">
                        @foreach ($defects as $report)
                            <li class="py-3 space-y-2">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <p class="text-gray-900 whitespace-pre-line">{{ $report->description }}</p>
                                        <div class="text-xs text-gray-500">
                                            {{ $report->reporter->name }} · {{ $report->created_at->format('d.m.Y') }}
                                            @if ($report->resolved_at) · erledigt {{ $report->resolved_at->format('d.m.Y') }}@if ($report->resolver) ({{ $report->resolver->name }})@endif @endif
                                        </div>
                                    </div>
                                    <x-status-badge :status="$report->status" />
                                </div>
                                @include('defects._status-actions')
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- Ausleih-Historie --}}
            <section class="bg-white shadow-sm rounded-lg p-6 lg:col-span-3">
                <h3 class="font-semibold text-gray-900 mb-4">Ausleih-Historie</h3>
                @if ($loans->isEmpty())
                    <p class="text-sm text-gray-600">Noch keine Ausleihen.</p>
                @else
                    <ul class="divide-y divide-gray-100 text-sm">
                        @foreach ($loans as $loan)
                            <li class="py-3 flex flex-wrap justify-between gap-2">
                                <div>
                                    <span class="text-gray-900">{{ $loan->user->name }}</span>
                                    @if ($loan->purpose) <span class="text-gray-500">· {{ $loan->purpose }}</span>@endif
                                    <div class="text-xs text-gray-500">
                                        Angefragt {{ $loan->requested_at->format('d.m.Y') }}
                                        @if ($loan->issued_at) · ausgegeben {{ $loan->issued_at->format('d.m.Y') }}@if ($loan->issuer) ({{ $loan->issuer->name }})@endif @endif
                                        @if ($loan->returned_at) · zurück {{ $loan->returned_at->format('d.m.Y') }}@if ($loan->receiver) ({{ $loan->receiver->name }})@endif @endif
                                    </div>
                                    @if ($loan->return_notes)
                                        <div class="text-xs text-gray-600 italic">„{{ $loan->return_notes }}“</div>
                                    @endif
                                </div>
                                <span class="text-gray-500">{{ $loan->status->label() }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
