{{-- Prüfungen: Formular (Prüftechnik/Admin) + Historie --}}
@if ($device->requires_inspection || $inspections->isNotEmpty())
    <section id="pruefung" class="bg-white shadow-sm rounded-lg p-6 lg:col-span-3 scroll-mt-6">
        <h3 class="font-semibold text-gray-900 mb-4">Prüfungen</h3>

        <div class="grid gap-6 lg:grid-cols-2">
            @can('create', App\Models\Inspection::class)
                @if ($device->requires_inspection)
                    <div>
                        @if ($device->status === App\Enums\DeviceStatus::Ausgeliehen)
                            <div class="rounded-md bg-yellow-50 border border-yellow-200 p-3 text-sm text-yellow-800">
                                Das Gerät ist ausgegeben ({{ $device->activeLoan?->user->name }}) und kann erst nach der Rückgabe geprüft werden.
                            </div>
                        @else
                            <form method="POST" action="{{ route('inspections.store', $device) }}" class="space-y-4"
                                x-data="{ result: @js(old('result', App\Enums\InspectionResult::Bestanden->value)) }">
                                @csrf
                                <div>
                                    <x-input-label for="inspected_at" value="Prüfdatum" />
                                    <x-text-input id="inspected_at" name="inspected_at" type="date" class="mt-1 block w-full text-base" required
                                        :value="old('inspected_at', today()->format('Y-m-d'))" :max="today()->format('Y-m-d')" />
                                    <x-input-error class="mt-1" :messages="$errors->inspection->get('inspected_at')" />
                                </div>

                                <fieldset>
                                    <legend class="block font-medium text-sm text-gray-700">Ergebnis</legend>
                                    <div class="mt-2 grid grid-cols-2 gap-3">
                                        @foreach (App\Enums\InspectionResult::cases() as $option)
                                            <label @class([
                                                'flex min-h-12 cursor-pointer items-center justify-center gap-2 rounded-lg border px-4 py-3 text-base font-medium',
                                            ]) :class="result === '{{ $option->value }}'
                                                ? '{{ $option === App\Enums\InspectionResult::Bestanden ? 'border-green-600 bg-green-50 text-green-800' : 'border-red-600 bg-red-50 text-red-800' }}'
                                                : 'border-gray-300 text-gray-700'">
                                                <input type="radio" name="result" value="{{ $option->value }}" x-model="result" class="sr-only">
                                                {{ $option->label() }}
                                            </label>
                                        @endforeach
                                    </div>
                                    <x-input-error class="mt-1" :messages="$errors->inspection->get('result')" />
                                </fieldset>

                                <div>
                                    <x-input-label for="inspection_notes">
                                        Bemerkung <span x-show="result === 'nicht_bestanden'" class="text-red-700">* (Mangel beschreiben)</span>
                                    </x-input-label>
                                    <textarea id="inspection_notes" name="notes" rows="2" maxlength="2000"
                                        :required="result === 'nicht_bestanden'"
                                        class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-base focus:border-indigo-500 focus:ring-indigo-500">{{ old('notes') }}</textarea>
                                    <x-input-error class="mt-1" :messages="$errors->inspection->get('notes')" />
                                </div>

                                <p x-show="result === 'nicht_bestanden'" class="text-sm text-red-700">
                                    Es wird automatisch eine Defektmeldung angelegt.
                                </p>

                                <x-action-button class="w-full">Prüfung speichern</x-action-button>
                            </form>
                        @endif
                    </div>
                @endif
            @endcan

            <div>
                <h4 class="text-sm font-medium text-gray-700 mb-2">Prüfhistorie</h4>
                @if ($inspections->isEmpty())
                    <p class="text-sm text-gray-600">Noch keine Prüfungen erfasst.</p>
                @else
                    <ul class="divide-y divide-gray-100 text-sm">
                        @foreach ($inspections as $inspection)
                            <li class="py-2 flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <span class="text-gray-900">{{ $inspection->inspected_at->format('d.m.Y') }}</span>
                                    <span class="text-gray-500">· {{ $inspection->inspector->name }}</span>
                                    @if ($inspection->notes)
                                        <div class="text-xs text-gray-600">{{ $inspection->notes }}</div>
                                    @endif
                                </div>
                                <x-status-badge :status="$inspection->result" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </section>
@endif
