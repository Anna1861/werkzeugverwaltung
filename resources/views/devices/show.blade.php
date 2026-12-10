@php
    $activeLoan = $device->activeLoan;
    $canRequest = ! $activeLoan
        && $device->status === App\Enums\DeviceStatus::Verfuegbar
        && auth()->user()->can('create', App\Models\Loan::class);
    $canReturn = $activeLoan
        && $activeLoan->status === App\Enums\LoanStatus::Ausgegeben
        && ! $activeLoan->return_requested_at
        && auth()->user()->can('requestReturn', $activeLoan);
    $hasMainAction = $canRequest || $canReturn;

    // Lager/Admin: Ausgabe, Ablehnung und Rücknahme direkt auf der Geräteseite (LoanPolicy)
    $isWarehouse = auth()->user()->hasRole(App\Enums\UserRole::Lager, App\Enums\UserRole::Admin);
    $canApprove = $activeLoan
        && $activeLoan->status === App\Enums\LoanStatus::Angefragt
        && auth()->user()->can('approve', $activeLoan);
    $canConfirmReturn = $activeLoan
        && $activeLoan->status === App\Enums\LoanStatus::Ausgegeben
        && auth()->user()->can('confirmReturn', $activeLoan);
    $activeLoan?->setRelation('device', $device);
    $openDefects = $defects->filter(fn ($report) => $report->status !== App\Enums\DefectStatus::Erledigt)->count();

    // Hauptaktion: auf dem Smartphone als feste Leiste unten, ab lg im Panel "Aktionen"
    $stickyBar = 'fixed inset-x-0 bottom-0 z-20 border-t border-border bg-surface px-4 pb-[calc(0.75rem+env(safe-area-inset-bottom))] pt-3 shadow-overlay lg:static lg:z-auto lg:border-0 lg:p-0 lg:shadow-none';
@endphp

<x-app-layout>
    <x-slot:title>{{ $device->inventory_number }}</x-slot:title>

    <x-page-header :title="$device->name">
        <x-slot:breadcrumb>
            <ol class="flex items-center gap-1.5">
                <li><a href="{{ route('devices.index') }}" class="text-ink-secondary hover:text-primary">Geräte</a></li>
                <li aria-hidden="true"><x-icon name="chevron-right" size="14" class="text-ink-muted" /></li>
                <li aria-current="page" class="tabular-nums text-ink">{{ $device->inventory_number }}</li>
            </ol>
        </x-slot:breadcrumb>
        <x-slot:meta>{{ $device->category->name }}</x-slot:meta>
        <x-slot:badge><x-status-pill :status="$device->status" /></x-slot:badge>
        @canany(['update', 'delete'], $device)
            <x-slot:actions>
                @can('update', $device)
                    <x-button variant="secondary" icon="pencil" :href="route('devices.edit', $device)">Gerät bearbeiten</x-button>
                @endcan
                @can('delete', $device)
                    <x-button type="button" variant="secondary" icon="trash" class="text-danger hover:text-danger"
                        x-data x-on:click="$dispatch('open-modal', 'delete-device')">Gerät löschen</x-button>
                @endcan
            </x-slot:actions>
        @endcanany
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-3 lg:items-start">
        {{-- Linke Spalte --}}
        <div class="space-y-6 lg:col-span-2">
            <x-panel title="Allgemein" icon="package">
                <dl class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
                    <div><dt class="text-meta text-ink-secondary">Kategorie</dt><dd class="mt-0.5">{{ $device->category->name }}</dd></div>
                    <div><dt class="text-meta text-ink-secondary">Hersteller</dt><dd class="mt-0.5">{{ $device->manufacturer ?? '–' }}</dd></div>
                    <div><dt class="text-meta text-ink-secondary">Modell</dt><dd class="mt-0.5">{{ $device->model ?? '–' }}</dd></div>
                    <div><dt class="text-meta text-ink-secondary">Seriennummer</dt><dd class="mt-0.5 tabular-nums">{{ $device->serial_number ?? '–' }}</dd></div>
                    @if ($device->notes)
                        <div class="sm:col-span-2"><dt class="text-meta text-ink-secondary">Notizen</dt><dd class="mt-0.5 whitespace-pre-line">{{ $device->notes }}</dd></div>
                    @endif
                </dl>
            </x-panel>

            <x-panel title="Standort und Zuweisung" icon="map-pin">
                <dl class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-meta text-ink-secondary">Lagerort</dt>
                        <dd class="mt-0.5">{{ $device->storage_location ?? '–' }}</dd>
                    </div>
                    <div>
                        <dt class="text-meta text-ink-secondary">Aktuell bei</dt>
                        <dd class="mt-1">
                            @if ($activeLoan)
                                <div class="flex items-center gap-3">
                                    <x-avatar :name="$activeLoan->user->name" />
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-medium">{{ $activeLoan->user->name }}</span>
                                            <x-status-pill :status="$activeLoan->status" />
                                        </div>
                                        <div class="text-meta text-ink-secondary">
                                            @if ($activeLoan->status === App\Enums\LoanStatus::Angefragt)
                                                Angefragt am <span class="tabular-nums">{{ $activeLoan->requested_at->format('d.m.Y') }}</span>
                                            @else
                                                Seit <span class="tabular-nums">{{ $activeLoan->issued_at->format('d.m.Y') }}</span>
                                            @endif
                                            @if ($activeLoan->purpose) · Baustelle: {{ $activeLoan->purpose }}@endif
                                        </div>
                                        @if ($activeLoan->return_requested_at)
                                            <div class="text-meta text-ink-secondary">Rückgabe gemeldet am <span class="tabular-nums">{{ $activeLoan->return_requested_at->format('d.m.Y') }}</span></div>
                                        @endif
                                    </div>
                                </div>
                            @else
                                Im Lager
                            @endif
                        </dd>
                    </div>
                </dl>
            </x-panel>

            @include('devices._inspections')

            <x-panel title="Defekte" icon="triangle-alert" :count="$openDefects ?: null" :padded="false">
                @if ($defects->isEmpty())
                    <x-empty-state icon="circle-check" title="Keine Defektmeldungen" text="Für dieses Gerät wurde noch kein Defekt gemeldet." class="!py-8" />
                @else
                    <ul class="divide-y divide-divider">
                        @foreach ($defects as $report)
                            <li class="space-y-2 px-5 py-4">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <p class="whitespace-pre-line">{{ $report->description }}</p>
                                    <x-status-pill :status="$report->status" />
                                </div>
                                <p class="text-meta text-ink-secondary">
                                    Gemeldet von {{ $report->reporter->name }} am <span class="tabular-nums">{{ $report->created_at->format('d.m.Y') }}</span>
                                    @if ($report->resolved_at)
                                        · erledigt am <span class="tabular-nums">{{ $report->resolved_at->format('d.m.Y') }}</span>@if ($report->resolver) von {{ $report->resolver->name }}@endif
                                    @endif
                                </p>
                                @include('defects._status-actions')
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>

            <x-panel title="Verlauf" icon="history">
                @if ($timeline->isEmpty())
                    <p class="text-body text-ink-secondary">Noch keine Ausleihen, Defekte oder Prüfungen.</p>
                @else
                    <ol>
                        @foreach ($timeline as $event)
                            <x-timeline-item :icon="$event['icon']" :tone="$event['tone']" :time="$event['at']" :relative="false" :last="$loop->last">
                                {{ $event['title'] }}
                                @if ($event['meta'])
                                    <x-slot:meta>{{ $event['meta'] }}</x-slot:meta>
                                @endif
                            </x-timeline-item>
                        @endforeach
                    </ol>
                @endif
            </x-panel>
        </div>

        {{-- Rechte Spalte --}}
        <div class="space-y-6 lg:sticky lg:top-8">
            <x-panel title="Aktionen" id="aktionen">
                <div class="space-y-4">
                    @if ($canRequest)
                        <form method="POST" action="{{ route('loans.store', $device) }}" class="{{ $stickyBar }}" data-mobile-actions>
                            @csrf
                            <x-label for="purpose" value="Baustelle" hint="(optional)" class="sr-only lg:not-sr-only lg:mb-1.5" />
                            <div class="flex gap-2 lg:flex-col">
                                <x-input id="purpose" name="purpose" :value="old('purpose')" maxlength="255" placeholder="Baustelle (optional)" class="flex-1" />
                                <x-button class="shrink-0 lg:w-full" icon="hand">Ausleihe anfragen</x-button>
                            </div>
                            <x-field-error class="mt-1.5" :messages="$errors->get('purpose')" />
                        </form>
                    @elseif ($canReturn)
                        <form method="POST" action="{{ route('loans.request-return', $activeLoan) }}" class="{{ $stickyBar }}" data-mobile-actions>
                            @csrf
                            <x-button class="w-full" icon="undo">Rückgabe melden</x-button>
                        </form>
                    @elseif ($activeLoan)
                        <p class="flex items-start gap-2 text-body text-ink-secondary">
                            <x-icon name="info" size="16" class="mt-0.5 text-ink-muted" />
                            @if ($activeLoan->status === App\Enums\LoanStatus::Angefragt)
                                Angefragt von {{ $activeLoan->user->name }}. Das Lager gibt das Gerät aus.
                            @elseif ($activeLoan->return_requested_at)
                                Rückgabe gemeldet. Das Lager bestätigt die Rücknahme.
                            @else
                                Ausgeliehen an {{ $activeLoan->user->name }}.
                            @endif
                        </p>
                    @elseif ($device->status !== App\Enums\DeviceStatus::Verfuegbar)
                        <p class="flex items-start gap-2 text-body text-ink-secondary">
                            <x-icon name="info" size="16" class="mt-0.5 text-ink-muted" />
                            Ausleihe nicht möglich: {{ $device->status->label() }}.
                        </p>
                    @endif

                    @cannot('create', App\Models\Loan::class)
                        <p class="flex items-start gap-2 text-body text-ink-secondary">
                            <x-icon name="info" size="16" class="mt-0.5 text-ink-muted" />
                            Ausleihen erfolgt durch Monteure.
                        </p>
                    @endcannot

                    @if ($isWarehouse)
                        @if ($canApprove)
                            <div class="grid grid-cols-2 gap-2">
                                <form method="POST" action="{{ route('loans.approve', $activeLoan) }}">
                                    @csrf
                                    <x-button class="w-full" icon="package-check">Ausgeben</x-button>
                                </form>
                                <x-button type="button" variant="secondary" class="w-full"
                                    x-data x-on:click="$dispatch('open-modal', 'reject-{{ $activeLoan->id }}')">Ablehnen</x-button>
                            </div>
                        @elseif ($canConfirmReturn)
                            <x-button type="button" :variant="$activeLoan->return_requested_at ? 'primary' : 'secondary'" class="w-full" icon="undo"
                                x-data x-on:click="$dispatch('open-modal', 'return-{{ $activeLoan->id }}')">Rücknahme bestätigen</x-button>
                        @else
                            <a href="{{ route('warehouse') }}" class="inline-flex items-center gap-1.5 text-body">
                                <x-icon name="warehouse" size="16" /> Zur Lager-Seite
                            </a>
                        @endif
                    @endif

                    <x-inspection-warning :device="$device" />
                    @if ($device->inspectionState() === 'due_soon')
                        <p class="flex items-start gap-2 rounded-control bg-warning-soft px-3 py-2 text-meta text-warning">
                            <x-icon name="calendar-clock" size="16" class="mt-px" />
                            <span>Prüfung bald fällig am <span class="tabular-nums">{{ $device->next_inspection_due->format('d.m.Y') }}</span>.</span>
                        </p>
                    @endif

                    @can('create', App\Models\DefectReport::class)
                        <x-button type="button" variant="secondary" icon="triangle-alert" class="w-full"
                            x-data x-on:click="$dispatch('open-modal', 'report-defect')">Defekt melden</x-button>
                    @endcan
                </div>
            </x-panel>

            <x-panel title="QR-Code" icon="qr-code">
                <div class="flex flex-col items-center text-center">
                    <div class="w-full max-w-[160px] [&>svg]:h-auto [&>svg]:w-full" role="img" aria-label="QR-Code für {{ $device->inventory_number }}">{!! $qrSvg !!}</div>
                    <div class="mt-2 text-card tabular-nums">{{ $device->inventory_number }}</div>
                    @can('create', App\Models\Device::class)
                        <a href="{{ route('devices.labels', ['ids' => [$device->id]]) }}" target="_blank" class="mt-2 inline-flex items-center gap-1.5 text-body">
                            <x-icon name="printer" size="16" /> Etikett drucken
                        </a>
                    @endcan
                </div>
            </x-panel>
        </div>
    </div>

    @if ($hasMainAction)
        {{-- Platz für die feste Aktionsleiste auf dem Smartphone --}}
        <div class="h-24 lg:hidden" aria-hidden="true"></div>
    @endif

    {{-- Modals --}}
    @if ($canApprove)
        @include('loans._reject-modal', ['loan' => $activeLoan])
    @elseif ($canConfirmReturn)
        @include('loans._return-modal', ['loan' => $activeLoan])
    @endif

    @can('create', App\Models\DefectReport::class)
        <x-modal name="report-defect" title="Defekt melden" :show="$errors->defect->any()">
            <form method="POST" action="{{ route('defects.store', $device) }}">
                @csrf
                <div class="space-y-4 px-5 py-4">
                    <p class="text-body text-ink-secondary">
                        Gerät <span class="font-medium tabular-nums text-ink">{{ $device->inventory_number }}</span> {{ $device->name }}
                    </p>
                    <div>
                        <x-label for="description" value="Was ist defekt?" />
                        <x-textarea id="description" name="description" rows="4" required minlength="5" maxlength="2000" class="mt-1.5"
                            :aria-invalid="$errors->defect->has('description') ? 'true' : null">{{ old('description') }}</x-textarea>
                        <x-field-error class="mt-1.5" :messages="$errors->defect->get('description')" />
                    </div>
                </div>
                <div class="flex flex-col-reverse gap-2 border-t border-divider px-5 py-4 sm:flex-row sm:justify-end">
                    <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'report-defect')">Abbrechen</x-button>
                    <x-button variant="danger">Defekt melden</x-button>
                </div>
            </form>
        </x-modal>
    @endcan

    @can('delete', $device)
        <x-modal name="delete-device" title="Gerät löschen">
            <form method="POST" action="{{ route('devices.destroy', $device) }}">
                @csrf
                @method('DELETE')
                <p class="px-5 py-4 text-body text-ink-secondary">
                    Möchten Sie Gerät <span class="font-medium tabular-nums text-ink">{{ $device->inventory_number }}</span>
                    <span class="font-medium text-ink">{{ $device->name }}</span> wirklich löschen? Der Verlauf bleibt erhalten.
                </p>
                <div class="flex flex-col-reverse gap-2 border-t border-divider px-5 py-4 sm:flex-row sm:justify-end">
                    <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'delete-device')">Abbrechen</x-button>
                    <x-button variant="danger" icon="trash">Gerät löschen</x-button>
                </div>
            </form>
        </x-modal>
    @endcan
</x-app-layout>
