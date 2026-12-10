@props(['device'])

@if ($device->inspectionState() === 'overdue')
    <div {{ $attributes->merge(['class' => 'flex items-start gap-2 rounded-control bg-danger-soft px-3 py-2 text-meta text-danger']) }} role="alert">
        <x-icon name="triangle-alert" size="16" class="mt-px" />
        <p><span class="font-medium">Prüffrist seit <span class="tabular-nums">{{ $device->next_inspection_due->format('d.m.Y') }}</span> überfällig.</span>
            Gerät vor der Ausgabe prüfen lassen.</p>
    </div>
@endif
