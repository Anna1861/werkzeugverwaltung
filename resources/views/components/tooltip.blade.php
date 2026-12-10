@props(['text', 'position' => 'top'])

{{-- Tooltip für Icon-Buttons: bei Hover und Fokus, Text zusätzlich als aria-label im Button setzen --}}
<span class="group/tooltip relative inline-flex">
    {{ $slot }}
    <span role="tooltip" @class([
        'pointer-events-none absolute left-1/2 z-40 -translate-x-1/2 whitespace-nowrap rounded-control bg-navy px-2 py-1 text-meta text-white opacity-0 shadow-overlay transition-opacity',
        'group-hover/tooltip:opacity-100 group-focus-within/tooltip:opacity-100',
        'bottom-full mb-2' => $position === 'top',
        'top-full mt-2' => $position !== 'top',
    ])>{{ $text }}</span>
</span>
