@props(['title', 'text' => null, 'icon' => 'inbox'])

<div {{ $attributes->merge(['class' => 'px-5 py-12 text-center']) }}>
    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-divider text-ink-secondary">
        <x-icon :name="$icon" size="22" />
    </span>
    <h3 class="mt-4 text-card text-ink">{{ $title }}</h3>
    @if ($text)
        <p class="mx-auto mt-1 max-w-sm text-body text-ink-secondary">{{ $text }}</p>
    @endif
    @isset($action)
        <div class="mt-5 flex justify-center gap-2">{{ $action }}</div>
    @endisset
</div>
