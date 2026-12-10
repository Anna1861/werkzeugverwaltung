@props(['href', 'active' => false, 'count' => null, 'tone' => null])

{{-- Segmentierter Filter-Chip (Link). Aktiver Chip: aria-current --}}
<a href="{{ $href }}" @if ($active) aria-current="page" @endif
    {{ $attributes->class([
        'inline-flex min-h-9 items-center gap-2 whitespace-nowrap rounded-control px-3 text-body font-medium transition-colors',
        'bg-surface text-ink shadow-panel ring-1 ring-border hover:text-ink' => $active,
        'text-ink-secondary hover:bg-surface/60 hover:text-ink' => ! $active,
    ]) }}>
    {{ $slot }}
    @if (! is_null($count))
        <span @class([
            'rounded-full px-1.5 text-meta tabular-nums',
            'bg-danger-soft text-danger' => $tone === 'danger' && $count > 0,
            'bg-warning-soft text-warning' => $tone === 'warning' && $count > 0,
            'bg-divider text-ink-secondary' => ! in_array($tone, ['danger', 'warning'], true) || $count === 0,
        ])>{{ $count }}</span>
    @endif
</a>
