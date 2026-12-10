@props(['name', 'size' => 'md', 'dark' => false])

{{-- Avatar mit Initialen (max. 2 Buchstaben) --}}
@php
    $initials = collect(preg_split('/\s+/u', trim($name)))
        ->filter()
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->pipe(fn ($parts) => $parts->count() > 1 ? $parts->first().$parts->last() : $parts->first());

    $sizes = [
        'sm' => 'h-6 w-6 text-[11px]',
        'md' => 'h-8 w-8 text-meta',
        'lg' => 'h-10 w-10 text-body',
    ];
@endphp

<span aria-hidden="true" {{ $attributes->class([
    'inline-flex shrink-0 items-center justify-center rounded-full font-semibold',
    $sizes[$size] ?? $sizes['md'],
    'bg-navy-hover text-white' => $dark,
    'bg-primary-soft text-primary' => ! $dark,
]) }}>{{ $initials }}</span>
