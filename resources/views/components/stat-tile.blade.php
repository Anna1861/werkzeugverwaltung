@props(['href', 'label', 'value', 'tone' => 'gray'])

@php
    $accent = match ($tone) {
        'red' => 'border-red-500 text-red-700',
        'orange' => 'border-orange-500 text-orange-700',
        'green' => 'border-green-500 text-green-700',
        'blue' => 'border-blue-500 text-blue-700',
        'yellow' => 'border-yellow-500 text-yellow-700',
        default => 'border-gray-300 text-gray-900',
    };
@endphp

<a href="{{ $href }}" {{ $attributes->merge(['class' => "block rounded-lg border-l-4 bg-white p-4 shadow-sm transition hover:shadow-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 $accent"]) }}>
    <div class="text-3xl font-semibold tabular-nums">{{ $value }}</div>
    <div class="mt-1 text-sm text-gray-600">{{ $label }}</div>
</a>
