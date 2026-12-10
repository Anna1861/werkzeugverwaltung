@props(['icon' => null, 'as' => 'a'])

@php
    $classes = 'flex min-h-10 w-full items-center gap-3 px-3 text-left text-body text-ink hover:bg-page hover:text-ink focus-visible:bg-page';
@endphp

@if ($as === 'button')
    <button {{ $attributes->merge(['type' => 'submit', 'class' => $classes]) }}>
        @if ($icon)<x-icon :name="$icon" size="16" class="text-ink-muted" />@endif
        {{ $slot }}
    </button>
@else
    <a {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<x-icon :name="$icon" size="16" class="text-ink-muted" />@endif
        {{ $slot }}
    </a>
@endif
