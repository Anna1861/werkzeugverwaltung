<?php

namespace App\Enums;

enum DefectStatus: string
{
    case Offen = 'offen';
    case InBearbeitung = 'in_bearbeitung';
    case Erledigt = 'erledigt';

    public function label(): string
    {
        return match ($this) {
            self::Offen => 'Offen',
            self::InBearbeitung => 'In Bearbeitung',
            self::Erledigt => 'Erledigt',
        };
    }

    /**
     * Farbton aus dem Design-System (success, primary, warning, danger, violet, neutral),
     * den x-status-pill auf Pill-Hintergrund (soft), Text und Punkt abbildet.
     */
    public function color(): string
    {
        return match ($this) {
            self::Offen => 'danger',
            self::InBearbeitung => 'warning',
            self::Erledigt => 'success',
        };
    }

    /**
     * @return list<self>
     */
    public static function unresolved(): array
    {
        return [self::Offen, self::InBearbeitung];
    }
}
