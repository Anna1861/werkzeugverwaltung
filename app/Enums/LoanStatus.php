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
     * Status, die als aktive Ausleihe gelten (max. eine pro Gerät).
     *
     * @return list<self>
     */
    public static function active(): array
    {
        return [self::Angefragt, self::Ausgegeben];
    }
}
