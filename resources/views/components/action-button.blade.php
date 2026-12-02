@props(['variant' => 'primary'])

@php
    $colors = match ($variant) {
        'success' => 'bg-green-600 hover:bg-green-700 focus:ring-green-500 text-white',
        'danger' => 'bg-red-600 hover:bg-red-700 focus:ring-red-500 text-white',
        'secondary' => 'bg-white hover:bg-gray-50 focus:ring-indigo-500 text-gray-700 border border-gray-300',
        default => 'bg-indigo-600 hover:bg-indigo-700 focus:ring-indigo-500 text-white',
    };
@endphp

{{-- Große Touch-Buttons (min. 48 px) für Smartphone/Tablet --}}
<button {{ $attributes->merge(['type' => 'submit', 'class' => "inline-flex min-h-12 items-center justify-center rounded-lg px-5 py-3 text-base font-semibold shadow-sm focus:outline-none focus:ring-2 focus:ring-offset-2 transition $colors"]) }}>
    {{ $slot }}
</button>
