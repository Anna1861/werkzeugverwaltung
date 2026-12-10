<?php

namespace App\Enums;

enum DeviceStatus: string
{
    case Verfuegbar = 'verfuegbar';
    case Ausgeliehen = 'ausgeliehen';
    case Defekt = 'defekt';
    case InPruefung = 'in_pruefung';
    case Ausgemustert = 'ausgemustert';

    public function label(): string
    {
        return match ($this) {
            self::Verfuegbar => 'Verfügbar',
            self::Ausgeliehen => 'Ausgeliehen',
            self::Defekt => 'Defekt',
            self::InPruefung => 'In Prüfung',
            self::Ausgemustert => 'Ausgemustert',
        };
    }

    /**
     * Farbton aus dem Design-System (success, primary, warning, danger, violet, neutral),
     * den x-status-pill auf Pill-Hintergrund (soft), Text und Punkt abbildet.
     */
    public function color(): string
    {
        return match ($this) {
            self::Verfuegbar => 'success',
            self::Ausgeliehen => 'primary',
            self::Defekt => 'danger',
            self::InPruefung => 'violet',
            self::Ausgemustert => 'neutral',
        };
    }
}
