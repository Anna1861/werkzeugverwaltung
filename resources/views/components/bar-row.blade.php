@props(['label', 'value', 'max', 'href' => null, 'sublabel' => null])

@php
    $percent = $max > 0 ? max(2, round($value / $max * 100)) : 0;
    $tag = $href ? 'a' : 'div';
@endphp

<li>
    <{{ $tag }} @if ($href) href="{{ $href }}" @endif class="group block text-ink hover:text-ink">
        <div class="flex items-baseline justify-between gap-3 text-body">
            <span class="truncate group-hover:text-primary">
                {{ $label }}
                @if ($sublabel) <span class="text-meta tabular-nums text-ink-muted">{{ $sublabel }}</span> @endif
            </span>
            <span class="font-medium tabular-nums">{{ $value }}</span>
        </div>
        <div class="mt-1.5 h-1.5 w-full rounded-full bg-divider" role="presentation">
            <div class="h-1.5 rounded-full bg-primary" style="width: {{ $percent }}%"></div>
        </div>
    </{{ $tag }}>
</li>
