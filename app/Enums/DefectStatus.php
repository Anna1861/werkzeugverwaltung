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
     * Tailwind-Klassen für Status-Badges.
     */
    public function color(): string
    {
        return match ($this) {
            self::Offen => 'bg-red-100 text-red-800',
            self::InBearbeitung => 'bg-yellow-100 text-yellow-800',
            self::Erledigt => 'bg-green-100 text-green-800',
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
