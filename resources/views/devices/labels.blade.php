<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Etiketten – {{ config('app.name') }}</title>
    <style>
        /* Schlicht schwarz-weiß, druckoptimiert */
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: #000; background: #fff; }
        .toolbar { display: flex; gap: 1rem; align-items: center; justify-content: space-between; padding: .75rem 1.5rem; border-bottom: 1px solid #000; }
        .toolbar a { color: #000; }
        .toolbar button { font: inherit; font-size: .95rem; padding: .5rem 1rem; border: 1px solid #000; border-radius: 6px; background: #000; color: #fff; cursor: pointer; }
        .sheet { display: grid; grid-template-columns: repeat(auto-fill, 63mm); gap: 3mm; padding: 10mm; }
        .label { width: 63mm; height: 34mm; padding: 2.5mm; display: flex; gap: 2.5mm; align-items: center; border: 1px solid #000; break-inside: avoid; page-break-inside: avoid; overflow: hidden; }
        .label .qr { flex: 0 0 28mm; width: 28mm; height: 28mm; }
        .label .qr svg { width: 100%; height: 100%; display: block; }
        .label .text { min-width: 0; display: flex; flex-direction: column; gap: 1mm; }
        .label .inv { font-weight: 600; font-size: 13pt; font-variant-numeric: tabular-nums; }
        .label .name { font-size: 7.5pt; line-height: 1.2; max-height: 3.6em; overflow: hidden; }
        .label .owner { font-size: 6.5pt; }
        .empty { padding: 2rem; text-align: center; }

        @page { size: A4 portrait; margin: 8mm; }
        @media print {
            .toolbar { display: none; }
            .sheet { padding: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div><strong>{{ $labels->count() }}</strong> {{ $labels->count() === 1 ? 'Etikett' : 'Etiketten' }}</div>
        <div style="display:flex; gap:1rem; align-items:center;">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('devices.index') }}">Zurück</a>
            <button type="button" onclick="window.print()">Etiketten drucken</button>
        </div>
    </div>

    @if ($labels->isEmpty())
        <p class="empty">Keine Geräte ausgewählt.</p>
    @else
        <main class="sheet">
            @foreach ($labels as $label)
                <div class="label">
                    <div class="qr">{!! $label['svg'] !!}</div>
                    <div class="text">
                        <div class="inv">{{ $label['device']->inventory_number }}</div>
                        <div class="name">{{ $label['device']->name }}</div>
                        <div class="owner">Elektro Taunus GmbH</div>
                    </div>
                </div>
            @endforeach
        </main>
    @endif
</body>
</html>
