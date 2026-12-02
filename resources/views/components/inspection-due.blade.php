@props(['device'])

@php
    $state = $device->inspectionState();
    $classes = match ($state) {
        'overdue' => 'text-red-700 font-semibold',
        'due_soon' => 'text-orange-600 font-semibold',
        default => 'text-gray-900',
    };
@endphp

@if ($state)
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 whitespace-nowrap '.$classes]) }}>
        {{ $device->next_inspection_due->format('d.m.Y') }}
        @if ($state === 'overdue')
            <span class="rounded bg-red-100 px-1.5 py-0.5 text-xs">überfällig</span>
        @elseif ($state === 'due_soon')
            <span class="rounded bg-orange-100 px-1.5 py-0.5 text-xs">bald fällig</span>
        @endif
    </span>
@else
    <span class="text-gray-400">–</span>
@endif
