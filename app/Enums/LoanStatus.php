<?php

namespace App\Enums;

enum LoanStatus: string
{
    case Angefragt = 'angefragt';
    case Ausgegeben = 'ausgegeben';
    case Zurueckgegeben = 'zurueckgegeben';
    case Abgelehnt = 'abgelehnt';

    public function label(): string
    {
        return match ($this) {
            self::Angefragt => 'Angefragt',
            self::Ausgegeben => 'Ausgegeben',
            self::Zurueckgegeben => 'Zurückgegeben',
            self::Abgelehnt => 'Abgelehnt',
        };
    }

    /**
     * Farbton aus dem Design-System (success, primary, warning, danger, violet, neutral),
     * den x-status-pill auf Pill-Hintergrund (soft), Text und Punkt abbildet.
     */
    public function color(): string
    {
        return match ($this) {
            self::Angefragt => 'warning',
            self::Ausgegeben => 'primary',
            self::Zurueckgegeben => 'success',
            self::Abgelehnt => 'neutral',
        };
    }

    /**
     * Status, die als aktive Ausleihe gelten (max. eine pro Gerät).
     *
     * @return list<self>
     */
    public static function active(): array
    {
        return [self::Angefragt, self::Ausgegeben];
    }
}
