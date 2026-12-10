@props(['disabled' => false])

<select @disabled($disabled) {{ $attributes->merge(['class' => 'block min-h-10 w-full rounded-control border-border bg-surface pe-9 text-body text-ink focus:border-primary focus:ring-1 focus:ring-primary disabled:bg-page disabled:text-ink-secondary aria-[invalid=true]:border-danger']) }}>
    {{ $slot }}
</select>
