@props(['title', 'subtitle' => null])

<div {{ $attributes->merge(['class' => 'mb-8 flex flex-wrap items-end justify-between gap-4']) }}>
    <div class="min-w-0">
        @isset($breadcrumb)
            <nav aria-label="Brotkrumen" class="mb-2 text-meta text-ink-secondary">{{ $breadcrumb }}</nav>
        @endisset
        @isset($meta)
            <div class="mb-1 text-meta text-ink-secondary">{{ $meta }}</div>
        @endisset
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-title text-ink">{{ $title }}</h1>
            @isset($badge)
                {{ $badge }}
            @endisset
        </div>
        @if ($subtitle || isset($description))
            <p class="mt-1 text-body text-ink-secondary">{{ $subtitle ?? $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
