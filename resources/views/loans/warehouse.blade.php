@php
    $returnRequested = $issued->filter(fn ($loan) => $loan->return_requested_at)->count();
@endphp

<x-app-layout>
    <x-slot:title>Lager</x-slot:title>

    <x-page-header title="Lager" subtitle="Anfragen ausgeben, Rückgaben annehmen." />

    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-stat-card icon="inbox" :tone="$requested->isNotEmpty() ? 'warning' : 'neutral'" label="Offene Anfragen" :value="$requested->count()" href="#anfragen" />
        <x-stat-card icon="undo" :tone="$returnRequested > 0 ? 'warning' : 'neutral'" label="Rückgabe gemeldet" :value="$returnRequested" href="#ausgeliehen" />
        <x-stat-card icon="package-check" label="Ausgeliehen" :value="$issued->count()" href="#ausgeliehen" />
    </div>

    <div class="grid gap-6 lg:grid-cols-2 lg:items-start">
        {{-- Offene Anfragen (älteste zuerst) --}}
        <x-panel id="anfragen" class="scroll-mt-8" title="Offene Anfragen" icon="inbox" :count="$requested->count()" :padded="false">
            @if ($requested->isEmpty())
                <x-empty-state icon="inbox" title="Keine offenen Anfragen" text="Neue Ausleihanfragen von Monteuren erscheinen hier." />
            @else
                <ul class="divide-y divide-divider">
                    @foreach ($requested as $loan)
                        <li id="anfrage-{{ $loan->id }}" class="scroll-mt-8 space-y-3 px-5 py-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ route('devices.show', $loan->device) }}" class="text-body font-semibold tabular-nums">{{ $loan->device->inventory_number }}</a>
                                    <div class="text-section text-ink">{{ $loan->device->name }}</div>
                                </div>
                                <span class="inline-flex shrink-0 items-center gap-1 text-meta text-ink-secondary" title="Angefragt am {{ $loan->requested_at->format('d.m.Y, H:i') }} Uhr">
                                    <x-icon name="clock" size="14" /> wartet {{ $loan->requested_at->diffForHumans(syntax: Carbon\CarbonInterface::DIFF_ABSOLUTE) }}
                                </span>
                            </div>

                            <div class="flex items-center gap-2 text-body">
                                <x-avatar :name="$loan->user->name" size="sm" />
                                <span class="font-medium">{{ $loan->user->name }}</span>
                            </div>

                            <dl class="grid grid-cols-2 gap-x-4 gap-y-1 text-meta">
                                <div><dt class="text-ink-secondary">Baustelle</dt><dd class="text-ink">{{ $loan->purpose ?? '–' }}</dd></div>
                                <div><dt class="text-ink-secondary">Lagerort</dt><dd class="text-ink">{{ $loan->device->storage_location ?? '–' }}</dd></div>
                                <div><dt class="text-ink-secondary">Angefragt am</dt><dd class="tabular-nums text-ink">{{ $loan->requested_at->format('d.m.Y, H:i') }} Uhr</dd></div>
                            </dl>

                            <x-inspection-warning :device="$loan->device" />

                            <div class="grid grid-cols-2 gap-3">
                                <form method="POST" action="{{ route('loans.approve', $loan) }}">
                                    @csrf
                                    <x-button size="lg" class="w-full" icon="package-check">Ausgeben</x-button>
                                </form>
                                <x-button type="button" variant="secondary" size="lg" class="w-full"
                                    x-data x-on:click="$dispatch('open-modal', 'reject-{{ $loan->id }}')">Ablehnen</x-button>
                            </div>

                            @include('loans._reject-modal')
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-panel>

        {{-- Ausgeliehene Geräte (gemeldete Rückgaben zuerst) --}}
        <x-panel id="ausgeliehen" class="scroll-mt-8" title="Ausgeliehen" icon="package-check" :count="$issued->count()" :padded="false">
            @if ($issued->isEmpty())
                <x-empty-state icon="package" title="Keine Geräte ausgeliehen" text="Ausgegebene Geräte erscheinen hier bis zur Rücknahme." />
            @else
                <ul class="divide-y divide-divider">
                    @foreach ($issued as $loan)
                        <li @class(['space-y-3 px-5 py-4', 'border-l-4 border-l-warning bg-warning-soft/40 pl-4' => $loan->return_requested_at])>
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ route('devices.show', $loan->device) }}" class="text-body font-semibold tabular-nums">{{ $loan->device->inventory_number }}</a>
                                    <div class="text-section text-ink">{{ $loan->device->name }}</div>
                                </div>
                                @if ($loan->return_requested_at)
                                    <x-status-pill tone="warning" label="Rückgabe gemeldet" class="shrink-0" />
                                @endif
                            </div>

                            <div class="flex items-center gap-2 text-body">
                                <x-avatar :name="$loan->user->name" size="sm" />
                                <span class="font-medium">{{ $loan->user->name }}</span>
                            </div>

                            <dl class="grid grid-cols-2 gap-x-4 gap-y-1 text-meta">
                                <div><dt class="text-ink-secondary">Baustelle</dt><dd class="text-ink">{{ $loan->purpose ?? '–' }}</dd></div>
                                <div><dt class="text-ink-secondary">Ausgegeben am</dt><dd class="tabular-nums text-ink">{{ $loan->issued_at->format('d.m.Y') }}</dd></div>
                                @if ($loan->return_requested_at)
                                    <div><dt class="text-ink-secondary">Rückgabe gemeldet am</dt><dd class="tabular-nums text-ink">{{ $loan->return_requested_at->format('d.m.Y, H:i') }} Uhr</dd></div>
                                @endif
                            </dl>

                            <x-inspection-warning :device="$loan->device" />

                            <x-button type="button" :variant="$loan->return_requested_at ? 'primary' : 'secondary'" size="lg" class="w-full" icon="undo"
                                x-data x-on:click="$dispatch('open-modal', 'return-{{ $loan->id }}')">Rücknahme bestätigen</x-button>

                            @include('loans._return-modal')
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-panel>
    </div>
</x-app-layout>
