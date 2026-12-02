@props(['status'])

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap '.$status->color()]) }}>
    {{ $status->label() }}
</span>
