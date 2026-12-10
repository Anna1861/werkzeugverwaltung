@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'icon' => null])

{{--
    Button / Link-Button. Als Submit-Button: beim Absenden deaktiviert + Spinner (Alpine),
    zurückgesetzt bei Rückkehr über den Verlauf (pageshow).
--}}
@php
    $base = 'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-control border font-medium transition-colors '
        .'disabled:cursor-not-allowed disabled:opacity-60';

    $sizes = [
        'sm' => 'min-h-8 px-3 text-meta',
        'md' => 'min-h-10 px-4 text-body',
        'lg' => 'min-h-12 px-5 text-[15px]',
    ];

    $variants = [
        'primary' => 'border-primary bg-primary text-white hover:border-primary-hover hover:bg-primary-hover hover:text-white',
        'secondary' => 'border-border bg-surface text-ink hover:bg-page hover:text-ink',
        'ghost' => 'border-transparent bg-transparent text-ink-secondary hover:bg-divider hover:text-ink',
        'danger' => 'border-danger bg-danger text-white hover:border-danger/90 hover:bg-danger/90 hover:text-white',
    ];

    $classes = implode(' ', [$base, $sizes[$size] ?? $sizes['md'], $variants[$variant] ?? $variants['primary']]);
    $iconSize = $size === 'sm' ? 16 : 18;
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<x-icon :name="$icon" :size="$iconSize" />@endif
        {{ $slot }}
    </a>
@else
    <button {{ $attributes->merge(['type' => 'submit', 'class' => $classes]) }}
        @if (($attributes->get('type') ?? 'submit') === 'submit')
            x-data="{ loading: false }"
            x-init="$el.form && $el.form.addEventListener('submit', (e) => { if (! e.defaultPrevented && (e.submitter ?? $el) === $el) loading = true })"
            x-on:pageshow.window="loading = false"
            x-bind:disabled="loading"
            x-bind:aria-busy="loading"
        @endif>
        @if (($attributes->get('type') ?? 'submit') === 'submit')
            <x-icon name="loader" :size="$iconSize" class="animate-spin" x-show="loading" x-cloak />
        @endif
        @if ($icon)<x-icon :name="$icon" :size="$iconSize" />@endif
        {{ $slot }}
    </button>
@endif
