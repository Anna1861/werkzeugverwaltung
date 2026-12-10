@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'flex items-start gap-2 rounded-control bg-success-soft px-3 py-2 text-body text-success']) }} role="status">
        <x-icon name="circle-check" size="16" class="mt-0.5" />
        <span>{{ $status }}</span>
    </div>
@endif
