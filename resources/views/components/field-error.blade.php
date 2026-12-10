@props(['messages' => []])

@if ($messages)
    <ul {{ $attributes->merge(['class' => 'space-y-1 text-meta text-danger']) }}>
        @foreach ((array) $messages as $message)
            <li class="flex items-start gap-1.5"><x-icon name="circle-alert" size="14" class="mt-0.5" />{{ $message }}</li>
        @endforeach
    </ul>
@endif
