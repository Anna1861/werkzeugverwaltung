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
}
