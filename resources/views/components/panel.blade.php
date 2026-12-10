@props(['title' => null, 'count' => null, 'padded' => true, 'icon' => null])

<section {{ $attributes->merge(['class' => 'rounded-panel border border-border bg-surface shadow-panel']) }}>
    @if ($title || isset($action))
        <header class="flex min-h-14 flex-wrap items-center justify-between gap-3 border-b border-divider px-5 py-3">
            @if ($title)
                <h2 class="flex items-center gap-2 text-section text-ink">
                    @if ($icon)<x-icon :name="$icon" size="18" class="text-ink-muted" />@endif
                    {{ $title }}
                    @if (! is_null($count))
                        <span class="rounded-full bg-divider px-2 py-0.5 text-meta font-medium tabular-nums text-ink-secondary">{{ $count }}</span>
                    @endif
                </h2>
            @endif
            @isset($action)
                <div class="flex flex-wrap items-center gap-2 text-body">{{ $action }}</div>
            @endisset
        </header>
    @endif
    <div @class(['px-5 py-4' => $padded])>
        {{ $slot }}
    </div>
</section>
