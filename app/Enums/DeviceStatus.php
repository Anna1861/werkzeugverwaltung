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
     * Tailwind-Klassen für Status-Badges.
     */
    public function color(): string
    {
        return match ($this) {
            self::Verfuegbar => 'bg-green-100 text-green-800',
            self::Ausgeliehen => 'bg-blue-100 text-blue-800',
            self::Defekt => 'bg-red-100 text-red-800',
            self::InPruefung => 'bg-yellow-100 text-yellow-800',
            self::Ausgemustert => 'bg-gray-200 text-gray-700',
        };
    }
}
