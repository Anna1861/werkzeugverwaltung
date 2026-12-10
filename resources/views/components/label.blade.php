@props(['value' => null, 'hint' => null])

<label {{ $attributes->merge(['class' => 'block text-body font-medium text-ink']) }}>
    {{ $value ?? $slot }}
    @if ($hint)
        <span class="font-normal text-ink-secondary">{{ $hint }}</span>
    @endif
</label>
