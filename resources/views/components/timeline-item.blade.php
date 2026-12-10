@props(['icon', 'tone' => 'neutral', 'time' => null, 'last' => false, 'relative' => true])

{{-- Eintrag in Verlauf / letzter Aktivität: Icon im Kreis, Titel (Slot), Meta-Zeile, Zeit --}}
@php
    $toneClasses = match ($tone) {
        'success' => 'bg-success-soft text-success',
        'primary' => 'bg-primary-soft text-primary',
        'warning' => 'bg-warning-soft text-warning',
        'danger' => 'bg-danger-soft text-danger',
        'violet' => 'bg-violet-soft text-violet',
        default => 'bg-neutral-soft text-neutral',
    };
@endphp

<li {{ $attributes->merge(['class' => 'relative flex gap-3 pb-5 last:pb-0']) }}>
    @unless ($last)
        <span class="absolute left-4 top-9 -bottom-0 w-px bg-divider" aria-hidden="true"></span>
    @endunless
    <span class="relative flex h-8 w-8 shrink-0 items-center justify-center rounded-full {{ $toneClasses }}">
        <x-icon :name="$icon" size="16" />
    </span>
    <div class="min-w-0 flex-1 pt-1">
        <div class="flex flex-wrap items-baseline justify-between gap-x-3">
            <div class="text-body text-ink">{{ $slot }}</div>
            @if ($time)
                <time datetime="{{ $time->toIso8601String() }}" title="{{ $time->format('d.m.Y, H:i') }} Uhr"
                    class="whitespace-nowrap text-meta tabular-nums text-ink-muted">{{ $relative ? $time->diffForHumans() : $time->format('d.m.Y') }}</time>
            @endif
        </div>
        @isset($meta)
            <div class="mt-0.5 text-meta text-ink-secondary">{{ $meta }}</div>
        @endisset
    </div>
</li>
