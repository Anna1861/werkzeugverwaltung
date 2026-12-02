<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Lager</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid gap-8 lg:grid-cols-2">
            {{-- Offene Anfragen --}}
            <section id="anfragen" class="scroll-mt-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-3">Offene Anfragen ({{ $requested->count() }})</h3>
                @forelse ($requested as $loan)
                    <article class="bg-white shadow-sm rounded-lg p-5 mb-4 space-y-3">
                        <div>
                            <a href="{{ route('devices.show', $loan->device) }}" class="text-sm font-mono text-indigo-600 hover:underline">{{ $loan->device->inventory_number }}</a>
                            <div class="text-lg font-medium text-gray-900">{{ $loan->device->name }}</div>
                            <div class="text-sm text-gray-600">
                                {{ $loan->user->name }} · angefragt am {{ $loan->requested_at->format('d.m.Y, H:i') }} Uhr
                            </div>
                            @if ($loan->purpose)
                                <div class="text-sm text-gray-600">Baustelle / Zweck: {{ $loan->purpose }}</div>
                            @endif
                            @if ($loan->device->storage_location)
                                <div class="text-sm text-gray-600">Lagerort: {{ $loan->device->storage_location }}</div>
                            @endif
                        </div>

                        <x-inspection-warning :device="$loan->device" />

                        <div class="grid grid-cols-2 gap-3">
                            <form method="POST" action="{{ route('loans.approve', $loan) }}">
                                @csrf
                                <x-action-button variant="success" class="w-full">Ausgeben</x-action-button>
                            </form>
                            <form method="POST" action="{{ route('loans.reject', $loan) }}"
                                onsubmit="return confirm('Anfrage von {{ $loan->user->name }} ablehnen?');">
                                @csrf
                                <x-action-button variant="danger" class="w-full">Ablehnen</x-action-button>
                            </form>
                        </div>
                    </article>
                @empty
                    <p class="text-sm text-gray-600">Keine offenen Anfragen.</p>
                @endforelse
            </section>

            {{-- Ausgeliehene Geräte --}}
            <section id="ausgeliehen" class="scroll-mt-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-3">Ausgeliehene Geräte ({{ $issued->count() }})</h3>
                @forelse ($issued as $loan)
                    <article @class([
                        'bg-white shadow-sm rounded-lg p-5 mb-4 space-y-3',
                        'ring-2 ring-blue-400' => $loan->return_requested_at,
                    ])>
                        <div>
                            <div class="flex items-start justify-between gap-3">
                                <a href="{{ route('devices.show', $loan->device) }}" class="text-sm font-mono text-indigo-600 hover:underline">{{ $loan->device->inventory_number }}</a>
                                @if ($loan->return_requested_at)
                                    <span class="rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-medium text-blue-800 whitespace-nowrap">
                                        Rückgabe gemeldet {{ $loan->return_requested_at->format('d.m.Y') }}
                                    </span>
                                @endif
                            </div>
                            <div class="text-lg font-medium text-gray-900">{{ $loan->device->name }}</div>
                            <div class="text-sm text-gray-600">
                                {{ $loan->user->name }} · seit {{ $loan->issued_at->format('d.m.Y') }}@if ($loan->purpose) · {{ $loan->purpose }}@endif
                            </div>
                        </div>

                        <x-inspection-warning :device="$loan->device" />

                        <details @if ($loan->return_requested_at || $errors->any() && old('loan_id') == $loan->id) open @endif class="group">
                            <summary class="cursor-pointer select-none text-sm font-medium text-indigo-600">Rücknahme erfassen</summary>
                            <form method="POST" action="{{ route('loans.confirm-return', $loan) }}" class="mt-3 space-y-3">
                                @csrf
                                <input type="hidden" name="loan_id" value="{{ $loan->id }}">
                                <div>
                                    <x-input-label :for="'return_notes_'.$loan->id" value="Notiz (Zustand, Zubehör …)" />
                                    <textarea id="return_notes_{{ $loan->id }}" name="return_notes" rows="2"
                                        class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-base focus:border-indigo-500 focus:ring-indigo-500">{{ old('loan_id') == $loan->id ? old('return_notes') : '' }}</textarea>
                                    @if (old('loan_id') == $loan->id)
                                        <x-input-error class="mt-1" :messages="$errors->get('return_notes')" />
                                    @endif
                                </div>
                                <label class="flex items-center gap-3 py-1">
                                    <input type="checkbox" name="defective" value="1" class="h-6 w-6 rounded border-gray-300 text-red-600 focus:ring-red-500"
                                        @checked(old('loan_id') == $loan->id && old('defective'))>
                                    <span class="text-base text-gray-800">Gerät ist defekt</span>
                                </label>
                                <x-action-button class="w-full">Rücknahme bestätigen</x-action-button>
                            </form>
                        </details>
                    </article>
                @empty
                    <p class="text-sm text-gray-600">Keine Geräte ausgeliehen.</p>
                @endforelse
            </section>
        </div>
    </div>
</x-app-layout>
