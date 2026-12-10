<?php

namespace App\Enums;

enum InspectionResult: string
{
    case Bestanden = 'bestanden';
    case NichtBestanden = 'nicht_bestanden';

    public function label(): string
    {
        return match ($this) {
            self::Bestanden => 'Bestanden',
            self::NichtBestanden => 'Nicht bestanden',
        };
    }

    /**
     * Farbton aus dem Design-System (success, primary, warning, danger, violet, neutral),
     * den x-status-pill auf Pill-Hintergrund (soft), Text und Punkt abbildet.
     */
    public function color(): string
    {
        return match ($this) {
            self::Bestanden => 'success',
            self::NichtBestanden => 'danger',
        };
    }
}
