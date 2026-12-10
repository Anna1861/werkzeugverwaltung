@props(['disabled' => false, 'icon' => null])

@php
    $classes = 'block min-h-10 w-full rounded-control border-border bg-surface text-body text-ink placeholder:text-ink-muted '
        .'focus:border-primary focus:ring-1 focus:ring-primary disabled:bg-page disabled:text-ink-secondary '
        .'aria-[invalid=true]:border-danger'.($icon ? ' ps-9' : '');
@endphp

@if ($icon)
    <div class="relative">
        <x-icon :name="$icon" size="16" class="pointer-events-none absolute start-3 top-1/2 -translate-y-1/2 text-ink-muted" />
        <input @disabled($disabled) {{ $attributes->merge(['class' => $classes]) }}>
    </div>
@else
    <input @disabled($disabled) {{ $attributes->merge(['class' => $classes]) }}>
@endif
