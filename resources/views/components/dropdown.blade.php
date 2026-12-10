@props(['align' => 'right', 'width' => 'w-56', 'direction' => 'down'])

{{-- Dropdown (Breeze-Basis, restylt). Slots: trigger, content --}}
@php
    $alignment = $align === 'left' ? 'start-0' : 'end-0';
    $position = $direction === 'up' ? 'bottom-full mb-2' : 'top-full mt-2';
@endphp

<div class="relative" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open && (open = false, $refs.trigger.querySelector('button')?.focus())">
    <div x-ref="trigger" x-on:click="open = ! open">
        {{ $trigger }}
    </div>

    <div x-show="open" x-cloak
        x-transition:enter="transition duration-100 ease-out" x-transition:enter-start="scale-95 opacity-0"
        x-transition:leave="transition duration-75 ease-in" x-transition:leave-end="scale-95 opacity-0"
        class="absolute z-50 {{ $position }} {{ $alignment }} {{ $width }} overflow-hidden rounded-control border border-border bg-surface py-1 text-ink shadow-overlay"
        x-on:click="open = false">
        {{ $content }}
    </div>
</div>
