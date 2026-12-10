@props(['name', 'title' => null, 'show' => false, 'maxWidth' => 'md'])

{{--
    Modal (Breeze-Basis). Öffnen: $dispatch('open-modal', 'name'), schließen: 'close-modal' / ESC / Overlay.
    Fokus bleibt im Dialog (Tab-Falle), beim Schließen zurück zum Auslöser.
--}}
@php
    $maxWidth = [
        'sm' => 'sm:max-w-sm',
        'md' => 'sm:max-w-md',
        'lg' => 'sm:max-w-lg',
        'xl' => 'sm:max-w-xl',
    ][$maxWidth] ?? 'sm:max-w-md';
@endphp

<div
    x-data="{
        show: @js($show),
        trigger: null,
        focusables() {
            return [...$el.querySelectorAll('a, button, input:not([type=hidden]), textarea, select, details, [tabindex]:not([tabindex=\'-1\'])')]
                .filter(el => ! el.hasAttribute('disabled') && el.offsetParent !== null)
        },
        firstFocusable() { return this.focusables()[0] },
        lastFocusable() { return this.focusables().slice(-1)[0] },
        nextFocusable() { return this.focusables()[this.nextFocusableIndex()] || this.firstFocusable() },
        prevFocusable() { return this.focusables()[this.prevFocusableIndex()] || this.lastFocusable() },
        nextFocusableIndex() { return (this.focusables().indexOf(document.activeElement) + 1) % (this.focusables().length + 1) },
        prevFocusableIndex() { return Math.max(0, this.focusables().indexOf(document.activeElement)) - 1 },
    }"
    x-init="$watch('show', value => {
        if (value) {
            trigger = document.activeElement;
            document.body.classList.add('overflow-hidden');
            $nextTick(() => ($el.querySelector('[autofocus]') ?? firstFocusable())?.focus());
        } else {
            document.body.classList.remove('overflow-hidden');
            trigger?.focus();
        }
    }); if (show) { document.body.classList.add('overflow-hidden'); $nextTick(() => ($el.querySelector('[autofocus]') ?? firstFocusable())?.focus()) }"
    x-on:open-modal.window="$event.detail == @js($name) ? show = true : null"
    x-on:close-modal.window="$event.detail == @js($name) ? show = false : null"
    x-on:keydown.escape.window="show = false"
    x-on:keydown.tab.prevent="$event.shiftKey || nextFocusable().focus()"
    x-on:keydown.shift.tab.prevent="prevFocusable().focus()"
    x-show="show"
    @unless ($show) x-cloak @endunless
    class="fixed inset-0 z-50 flex items-end justify-center overflow-y-auto px-4 py-6 sm:items-center"
    role="dialog" aria-modal="true" @if ($title) aria-labelledby="modal-{{ $name }}-title" @endif
>
    <div x-show="show" x-on:click="show = false" class="fixed inset-0 bg-navy/50"
        x-transition:enter="duration-150 ease-out" x-transition:enter-start="opacity-0"
        x-transition:leave="duration-100 ease-in" x-transition:leave-end="opacity-0"></div>

    <div x-show="show"
        x-transition:enter="duration-150 ease-out" x-transition:enter-start="translate-y-2 opacity-0"
        x-transition:leave="duration-100 ease-in" x-transition:leave-end="opacity-0"
        {{ $attributes->merge(['class' => "relative w-full $maxWidth rounded-panel bg-surface shadow-overlay"]) }}>
        @if ($title)
            <div class="flex items-start justify-between gap-4 border-b border-divider px-5 py-4">
                <h2 id="modal-{{ $name }}-title" class="text-section text-ink">{{ $title }}</h2>
                <x-tooltip text="Schließen" position="bottom">
                    <button type="button" x-on:click="show = false" aria-label="Dialog schließen" class="-m-1 rounded-control p-1 text-ink-muted hover:bg-divider hover:text-ink">
                        <x-icon name="x" size="18" />
                    </button>
                </x-tooltip>
            </div>
        @endif
        {{ $slot }}
    </div>
</div>
