@props(['status' => null, 'tone' => null, 'label' => null])

{{--
    Pill: soft-Hintergrund + kräftiger Text + Punkt.
    Für Status-Enums mit label()/color() oder frei über tone + label.
--}}
@php
    $tone ??= $status?->color() ?? 'neutral';
    $label ??= $status?->label();

    $classes = match ($tone) {
        'success' => 'bg-success-soft text-success',
        'primary' => 'bg-primary-soft text-primary',
        'warning' => 'bg-warning-soft text-warning',
        'danger' => 'bg-danger-soft text-danger',
        'violet' => 'bg-violet-soft text-violet',
        default => 'bg-neutral-soft text-neutral',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-meta font-medium $classes"]) }}>
    <span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>{{ $label ?? $slot }}
</span>
