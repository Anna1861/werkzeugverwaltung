@props(['label', 'value', 'icon', 'href' => null, 'hint' => null, 'tone' => 'neutral'])

{{-- Kennzahl: Icon, Zahl, Label; optional Link und Hinweiszeile --}}
@php
    $iconClasses = match ($tone) {
        'success' => 'bg-success-soft text-success',
        'primary' => 'bg-primary-soft text-primary',
        'warning' => 'bg-warning-soft text-warning',
        'danger' => 'bg-danger-soft text-danger',
        'violet' => 'bg-violet-soft text-violet',
        default => 'bg-neutral-soft text-neutral',
    };
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif
    {{ $attributes->merge(['class' => 'group flex flex-col rounded-panel border border-border bg-surface p-5 text-ink shadow-panel'.($href ? ' transition-colors hover:border-primary hover:text-ink' : '')]) }}>
    <div class="flex items-start justify-between gap-3">
        <span class="flex h-9 w-9 items-center justify-center rounded-control {{ $iconClasses }}">
            <x-icon :name="$icon" size="18" />
        </span>
        @if ($href)
            <x-icon name="chevron-right" size="16" class="text-ink-muted transition-colors group-hover:text-primary" />
        @endif
    </div>
    <div class="mt-4 text-metric tabular-nums">{{ $value }}</div>
    <div class="mt-0.5 text-body text-ink-secondary">{{ $label }}</div>
    @if ($hint)
        <div class="mt-2 border-t border-divider pt-2 text-meta text-ink-secondary">{{ $hint }}</div>
    @endif
</{{ $tag }}>
