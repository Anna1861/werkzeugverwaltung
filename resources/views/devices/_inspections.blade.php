{{-- Panel "Prüfung": Stammdaten der Prüfpflicht, Formular (Prüftechnik/Admin) und Prüfhistorie --}}
@php
    $lastInspection = $inspections->first();
@endphp

<x-panel title="Prüfung" icon="shield-check" id="pruefung" class="scroll-mt-8">
    @if (! $device->requires_inspection && $inspections->isEmpty())
        <p class="text-body text-ink-secondary">Dieses Gerät ist nicht prüfpflichtig.</p>
    @else
        <dl class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
            <div>
                <dt class="text-meta text-ink-secondary">Prüfpflicht</dt>
                <dd class="mt-0.5">{{ $device->requires_inspection ? 'Ja, DGUV V3' : 'Nein' }}</dd>
            </div>
            <div>
                <dt class="text-meta text-ink-secondary">Intervall</dt>
                <dd class="mt-0.5 tabular-nums">{{ $device->inspection_interval_months ? 'alle '.$device->inspection_interval_months.' Monate' : '–' }}</dd>
            </div>
            <div>
                <dt class="text-meta text-ink-secondary">Nächste Prüfung</dt>
                <dd class="mt-0.5"><x-due-date :device="$device" /></dd>
            </div>
            <div>
                <dt class="text-meta text-ink-secondary">Letzte Prüfung</dt>
                <dd class="mt-0.5">
                    @if ($lastInspection)
                        <span class="tabular-nums">{{ $lastInspection->inspected_at->format('d.m.Y') }}</span>
                        <x-status-pill :status="$lastInspection->result" class="ms-1" />
                    @else
                        <span class="text-ink-muted">–</span>
                    @endif
                </dd>
            </div>
        </dl>

        @can('create', App\Models\Inspection::class)
            @if ($device->requires_inspection)
                <div class="mt-5 border-t border-divider pt-5">
                    <h3 class="mb-3 text-card text-ink">Prüfung erfassen</h3>
                    @if ($device->status === App\Enums\DeviceStatus::Ausgeliehen)
                        <p class="flex items-start gap-2 rounded-control bg-warning-soft px-3 py-2 text-meta text-warning">
                            <x-icon name="circle-alert" size="16" class="mt-px" />
                            Gerät ist an {{ $device->activeLoan?->user->name }} ausgegeben. Prüfung erst nach der Rückgabe möglich.
                        </p>
                    @else
                        <form method="POST" action="{{ route('inspections.store', $device) }}" class="grid gap-4 sm:grid-cols-2"
                            x-data="{ result: @js(old('result', App\Enums\InspectionResult::Bestanden->value)) }">
                            @csrf
                            <div>
                                <x-label for="inspected_at" value="Prüfdatum" />
                                <x-input id="inspected_at" name="inspected_at" type="date" class="mt-1.5 tabular-nums" required
                                    :value="old('inspected_at', today()->format('Y-m-d'))" :max="today()->format('Y-m-d')" />
                                <x-field-error class="mt-1.5" :messages="$errors->inspection->get('inspected_at')" />
                            </div>

                            <fieldset>
                                <legend class="text-body font-medium text-ink">Ergebnis</legend>
                                <div class="mt-1.5 grid grid-cols-2 gap-2">
                                    @foreach (App\Enums\InspectionResult::cases() as $option)
                                        <label class="flex min-h-10 cursor-pointer items-center justify-center rounded-control border px-3 text-body font-medium has-[:focus-visible]:outline has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-primary"
                                            :class="result === '{{ $option->value }}'
                                                ? '{{ $option === App\Enums\InspectionResult::Bestanden ? 'border-success bg-success-soft text-success' : 'border-danger bg-danger-soft text-danger' }}'
                                                : 'border-border bg-surface text-ink'">
                                            <input type="radio" name="result" value="{{ $option->value }}" x-model="result" class="sr-only">
                                            {{ $option->label() }}
                                        </label>
                                    @endforeach
                                </div>
                                <x-field-error class="mt-1.5" :messages="$errors->inspection->get('result')" />
                            </fieldset>

                            <div class="sm:col-span-2">
                                <x-label for="inspection_notes">
                                    Bemerkung <span x-show="result === 'nicht_bestanden'" class="font-normal text-ink-secondary">(Mangel beschreiben, Pflicht)</span>
                                </x-label>
                                <x-textarea id="inspection_notes" name="notes" rows="2" maxlength="2000" class="mt-1.5"
                                    x-bind:required="result === 'nicht_bestanden'">{{ old('notes') }}</x-textarea>
                                <x-field-error class="mt-1.5" :messages="$errors->inspection->get('notes')" />
                            </div>

                            <div class="flex flex-wrap items-center gap-3 sm:col-span-2">
                                <x-button icon="shield-check">Prüfung erfassen</x-button>
                                <p x-show="result === 'nicht_bestanden'" class="text-meta text-ink-secondary">
                                    Beim Erfassen wird automatisch eine Defektmeldung angelegt.
                                </p>
                            </div>
                        </form>
                    @endif
                </div>
            @endif
        @endcan

        <div class="mt-5 border-t border-divider pt-5">
            <h3 class="mb-2 text-card text-ink">Prüfhistorie</h3>
            @if ($inspections->isEmpty())
                <p class="text-body text-ink-secondary">Noch keine Prüfungen erfasst.</p>
            @else
                <ul class="divide-y divide-divider">
                    @foreach ($inspections as $inspection)
                        <li class="flex flex-wrap items-start justify-between gap-2 py-2.5 first:pt-0 last:pb-0">
                            <div>
                                <span class="tabular-nums">{{ $inspection->inspected_at->format('d.m.Y') }}</span>
                                <span class="text-ink-secondary">· {{ $inspection->inspector->name }}</span>
                                @if ($inspection->notes)
                                    <div class="text-meta text-ink-secondary">{{ $inspection->notes }}</div>
                                @endif
                            </div>
                            <x-status-pill :status="$inspection->result" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif
</x-panel>
