@props(['device'])

{{-- Nächste Prüfung: Datum + Pill "überfällig" / "bald fällig" --}}
@php
    $state = $device->inspectionState();
@endphp

@if ($state)
    <span {{ $attributes->merge(['class' => 'inline-flex flex-wrap items-center gap-x-2 gap-y-1 tabular-nums '.match ($state) {
        'overdue' => 'font-medium text-danger',
        'due_soon' => 'font-medium text-warning',
        default => 'text-ink',
    }]) }}>
        {{ $device->next_inspection_due->format('d.m.Y') }}
        @if ($state === 'overdue')
            <x-status-pill tone="danger" label="überfällig" />
        @elseif ($state === 'due_soon')
            <x-status-pill tone="warning" label="bald fällig" />
        @endif
    </span>
@else
    <span {{ $attributes->merge(['class' => 'text-ink-muted']) }}>–</span>
@endif
