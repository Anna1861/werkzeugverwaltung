<x-app-layout>
    <x-slot:title>Meine Geräte</x-slot:title>

    <x-page-header title="Meine Geräte" subtitle="Ausgeliehene Geräte und offene Anfragen.">
        <x-slot:actions>
            <x-button variant="secondary" icon="search" :href="route('devices.index')">Gerät suchen</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-2 lg:items-start">
        <x-panel title="Ausgeliehen" icon="package-check" :count="$issued->count()" :padded="false">
            @if ($issued->isEmpty())
                <x-empty-state icon="package" title="Keine Geräte ausgeliehen" text="Suchen Sie ein Gerät und fragen Sie die Ausleihe an.">
                    <x-slot:action><x-button icon="search" :href="route('devices.index')">Gerät suchen</x-button></x-slot:action>
                </x-empty-state>
            @else
                <ul class="divide-y divide-divider">
                    @foreach ($issued as $loan)
                        <li class="space-y-3 px-5 py-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ route('devices.show', $loan->device) }}" class="text-body font-semibold tabular-nums">{{ $loan->device->inventory_number }}</a>
                                    <div class="font-medium text-ink">{{ $loan->device->name }}</div>
                                    <div class="text-meta text-ink-secondary">
                                        Seit <span class="tabular-nums">{{ $loan->issued_at->format('d.m.Y') }}</span>@if ($loan->purpose) · Baustelle: {{ $loan->purpose }}@endif
                                    </div>
                                </div>
                                @if ($loan->return_requested_at)
                                    <x-status-pill tone="warning" label="Rückgabe gemeldet" class="shrink-0" />
                                @else
                                    <x-status-pill :status="$loan->status" class="shrink-0" />
                                @endif
                            </div>
                            @if ($loan->return_requested_at)
                                <p class="flex items-start gap-2 rounded-control bg-warning-soft px-3 py-2 text-meta text-warning">
                                    <x-icon name="info" size="16" class="mt-px" />
                                    <span>Rückgabe gemeldet am <span class="tabular-nums">{{ $loan->return_requested_at->format('d.m.Y') }}</span>. Bitte geben Sie das Gerät im Lager ab.</span>
                                </p>
                            @else
                                <form method="POST" action="{{ route('loans.request-return', $loan) }}">
                                    @csrf
                                    <x-button class="w-full sm:w-auto" icon="undo">Rückgabe melden</x-button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-panel>

        <x-panel title="Offene Anfragen" icon="hand" :count="$requested->count()" :padded="false">
            @if ($requested->isEmpty())
                <x-empty-state icon="inbox" title="Keine offenen Anfragen" text="Angefragte Geräte erscheinen hier, bis das Lager sie ausgibt.">
                    <x-slot:action><x-button variant="secondary" icon="search" :href="route('devices.index')">Gerät suchen</x-button></x-slot:action>
                </x-empty-state>
            @else
                <ul class="divide-y divide-divider">
                    @foreach ($requested as $loan)
                        <li class="flex items-start justify-between gap-3 px-5 py-4">
                            <div class="min-w-0">
                                <a href="{{ route('devices.show', $loan->device) }}" class="text-body font-semibold tabular-nums">{{ $loan->device->inventory_number }}</a>
                                <div class="font-medium text-ink">{{ $loan->device->name }}</div>
                                <div class="text-meta text-ink-secondary">
                                    Angefragt am <span class="tabular-nums">{{ $loan->requested_at->format('d.m.Y') }}</span>@if ($loan->purpose) · Baustelle: {{ $loan->purpose }}@endif
                                </div>
                                <div class="mt-1 text-meta text-ink-secondary">Wartet auf Ausgabe im Lager.</div>
                            </div>
                            <x-status-pill :status="$loan->status" class="shrink-0" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-panel>
    </div>
</x-app-layout>
