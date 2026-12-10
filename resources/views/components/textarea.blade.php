@props(['disabled' => false])

<textarea @disabled($disabled) {{ $attributes->merge(['class' => 'block w-full rounded-control border-border bg-surface text-body text-ink placeholder:text-ink-muted focus:border-primary focus:ring-1 focus:ring-primary disabled:bg-page disabled:text-ink-secondary aria-[invalid=true]:border-danger']) }}>{{ $slot }}</textarea>
