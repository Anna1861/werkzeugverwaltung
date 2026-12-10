{{-- Flash-Meldungen als Toast oben rechts: schließbar, Ausblenden nach 5 s --}}
@php
    $messages = array_filter([
        'success' => session('success'),
        'error' => session('error'),
    ]);
@endphp

<div aria-live="polite" class="pointer-events-none fixed inset-x-4 top-4 z-[60] flex flex-col items-end gap-3 sm:inset-x-auto sm:right-6 sm:top-6 sm:w-96">
    @foreach ($messages as $type => $message)
        <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 5000)" x-show="show"
            x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="-translate-y-2 opacity-0"
            x-transition:leave="transition duration-150 ease-in" x-transition:leave-end="opacity-0"
            role="{{ $type === 'error' ? 'alert' : 'status' }}"
            class="pointer-events-auto flex w-full items-start gap-3 rounded-panel border border-border bg-surface p-4 shadow-overlay">
            <x-icon :name="$type === 'error' ? 'circle-alert' : 'circle-check'" size="20"
                @class(['mt-px', 'text-danger' => $type === 'error', 'text-success' => $type === 'success']) />
            <p class="flex-1 text-body text-ink">{{ $message }}</p>
            <button type="button" x-on:click="show = false" class="-m-1 rounded-control p-1 text-ink-muted hover:bg-divider hover:text-ink">
                <x-icon name="x" size="16" />
                <span class="sr-only">Meldung schließen</span>
            </button>
        </div>
    @endforeach
</div>
