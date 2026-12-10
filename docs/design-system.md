# Design-System v2 „Premium Industrial“

Ruhig, dicht, sachlich. Tokens in `tailwind.config.js` (ersetzt die Tailwind-Palette komplett), Komponenten in `resources/views/components`.

## Tokens

| Gruppe | Tailwind-Klasse | Wert |
|---|---|---|
| Sidebar | `navy`, `navy-hover`, `navy-text` | #0F1B2D, #1A2A42, #A9B4C6 |
| Aktion | `primary`, `primary-hover`, `primary-soft` | #2557D6, #1D46B0, #EAF0FD |
| Flächen | `page`, `surface` | #F5F7FA, #FFFFFF |
| Linien | `border`, `divider` | #E3E8EF, #EEF2F6 |
| Text (Token „text“) | `ink`, `ink-secondary`, `ink-muted` | #1A2230, #5B6576, #8A93A3 |
| Status | `success`, `warning`, `danger`, `violet`, `neutral` (+ `-soft`) | grün, orange, rot, violett (In Prüfung), grau (Ausgemustert) |

- **Schrift:** Geist Sans lokal (`@fontsource/geist-sans`, 400/500/600). Zahlen, Daten, Inventarnummern: `tabular-nums`.
- **Typo-Skala:** `text-title` 24/600 (Seitentitel) · `text-section` 16/600 · `text-card` 14/600 · `text-metric` 28/600 · `text-body` 14/400 · `text-meta` 13/400.
- **Radius:** `rounded-control` 8px (Buttons, Inputs), `rounded-panel` 12px (Panels, Modals), `rounded-full` (Pills, Avatare).
- **Schatten:** nur `shadow-panel` (Panels) und `shadow-overlay` (Dropdowns, Modals, Toasts).
- **Fokus:** globaler 2px-`primary`-Ring mit 2px Offset (`:focus-visible`). `prefers-reduced-motion` schaltet Animationen ab.

## Komponenten

`icon` (Lucide inline, `name`/`size`) · `button` (primary/secondary/ghost/danger, sm/md/lg, Spinner beim Submit) · `input` (optional `icon`) · `select` · `textarea` · `label` · `field-error` · `status-pill` (soft-Hintergrund + Text + Punkt) · `due-date` · `panel` (Titel, Zähler, Aktion) · `stat-card` · `page-header` · `empty-state` · `toast` · `modal` · `tooltip` · `timeline-item` · `dropdown`/`dropdown-link` · `chip` (segmentierte Filter) · `avatar` (Initialen) · `inspection-warning` · `bar-row`.

Status-Enums liefern in `color()` einen Ton (`success`, `primary`, `warning`, `danger`, `violet`, `neutral`), den `x-status-pill` abbildet.

## Regeln

1. Keine Gradients, kein Glassmorphism, keine ALL-CAPS-Labels, kein `font-mono`, keine Tailwind-Standardfarben.
2. Seiten: `x-page-header` + Inhalte in `x-panel`. Inhalt `max-w-7xl px-6 lg:px-10 py-8`.
3. Listen: ab `md` Tabelle, darunter Zeilenliste. Ganze Zeile klickbar über Link-Overlay, nie verschachtelte Links.
4. Gefährliche oder endgültige Aktionen (Löschen, Ablehnen, Rücknahme) immer über `x-modal`, nie `confirm()`.
5. Texte deutsch, Sie-Form, Verb zuerst; gleiche Aktion = gleicher Name in Button und Toast. Keine Pfeile, kein „&“.
6. Leere Zustände immer mit `x-empty-state` (Icon, Titel, ein Satz, ggf. Aktion).
7. Buttons/Links mit Rechten nur innerhalb von `@can`.
8. Status nie nur über Farbe: Pill zeigt immer den Text.
