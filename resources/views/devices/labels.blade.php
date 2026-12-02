<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Etiketten – {{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: #111; background: #f3f4f6; }
        .toolbar { display: flex; gap: 1rem; align-items: center; justify-content: space-between; padding: 1rem 1.5rem; background: #fff; border-bottom: 1px solid #e5e7eb; }
        .toolbar button { font-size: 1rem; padding: .6rem 1.2rem; border: 0; border-radius: .5rem; background: #4f46e5; color: #fff; cursor: pointer; }
        .toolbar a { color: #4b5563; }
        .sheet { display: grid; grid-template-columns: repeat(auto-fill, 63mm); gap: 3mm; padding: 10mm; justify-content: center; }
        .label { width: 63mm; height: 34mm; padding: 2.5mm; display: flex; gap: 2.5mm; align-items: center; background: #fff; border: 1px dashed #9ca3af; break-inside: avoid; page-break-inside: avoid; overflow: hidden; }
        .label .qr { flex: 0 0 28mm; width: 28mm; height: 28mm; }
        .label .qr svg { width: 100%; height: 100%; display: block; }
        .label .text { min-width: 0; display: flex; flex-direction: column; gap: 1mm; }
        .label .inv { font-family: ui-monospace, Menlo, Consolas, monospace; font-weight: 700; font-size: 13pt; letter-spacing: .02em; }
        .label .name { font-size: 7.5pt; line-height: 1.2; max-height: 3.6em; overflow: hidden; }
        .label .owner { font-size: 6pt; color: #4b5563; text-transform: uppercase; letter-spacing: .05em; }
        .empty { padding: 2rem; text-align: center; color: #4b5563; }

        @page { size: A4 portrait; margin: 8mm; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .sheet { padding: 0; justify-content: start; }
            .label { border-color: #d1d5db; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div><strong>{{ $labels->count() }}</strong> Etiketten</div>
        <div style="display:flex; gap:1rem; align-items:center;">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('devices.index') }}">Zurück</a>
            <button type="button" onclick="window.print()">Drucken</button>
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
