@props(['device'])

@if ($device->inspectionState() === 'overdue')
    <div {{ $attributes->merge(['class' => 'flex items-start gap-2 rounded-md border border-red-200 bg-red-50 p-3 text-sm text-red-800']) }} role="alert">
        <span aria-hidden="true">⚠</span>
        <span>Prüffrist seit {{ $device->next_inspection_due->format('d.m.Y') }} überfällig – Gerät vor Ausgabe prüfen lassen.</span>
    </div>
@endif
