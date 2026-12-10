@php
    $tabs = ['' => 'Alle'] + collect($statuses)->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all();
@endphp

<x-app-layout>
    <x-slot:title>Defekte</x-slot:title>

    <x-page-header title="Defekte" :subtitle="$reports->total().' '.($reports->total() === 1 ? 'Meldung' : 'Meldungen')" />

    <nav class="mb-6 -mx-1 overflow-x-auto px-1 pb-1" aria-label="Nach Status filtern">
        <div class="inline-flex gap-1 rounded-control bg-divider p-1">
            @foreach ($tabs as $value => $label)
                <x-chip :href="route('defects.index', array_filter(['status' => $value]))"
                    :active="($currentStatus?->value ?? '') === $value">{{ $label }}</x-chip>
            @endforeach
        </div>
    </nav>

    <x-panel :padded="false">
        @if ($reports->isEmpty())
            <x-empty-state icon="circle-check" title="Keine Defektmeldungen" text="In dieser Ansicht gibt es keine Meldungen.">
                @if ($currentStatus)
                    <x-slot:action><x-button variant="secondary" :href="route('defects.index')">Alle Meldungen anzeigen</x-button></x-slot:action>
                @endif
            </x-empty-state>
        @else
            <ul class="divide-y divide-divider">
                @foreach ($reports as $report)
                    <li class="space-y-2 px-5 py-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                @if ($report->device->trashed())
                                    <span class="font-semibold tabular-nums">{{ $report->device->inventory_number }}</span>
                                @else
                                    <a href="{{ route('devices.show', $report->device) }}" class="font-semibold tabular-nums">{{ $report->device->inventory_number }}</a>
                                @endif
                                <span class="font-medium text-ink">{{ $report->device->name }}</span>
                                @if ($report->device->trashed())
                                    <span class="text-meta text-ink-secondary">(Gerät gelöscht)</span>
                                @endif
                                <div class="text-meta text-ink-secondary">{{ $report->device->category->name }}</div>
                            </div>
                            <x-status-pill :status="$report->status" />
                        </div>
                        <p class="whitespace-pre-line text-ink">{{ $report->description }}</p>
                        <p class="text-meta text-ink-secondary">
                            Meldung <span class="tabular-nums">#{{ $report->id }}</span> von {{ $report->reporter->name }} am <span class="tabular-nums">{{ $report->created_at->format('d.m.Y') }}</span>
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

    <div class="mt-6">{{ $reports->links() }}</div>
</x-app-layout>
