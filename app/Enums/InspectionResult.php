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
     * Tailwind-Klassen für Status-Badges.
     */
    public function color(): string
    {
        return match ($this) {
            self::Bestanden => 'bg-green-100 text-green-800',
            self::NichtBestanden => 'bg-red-100 text-red-800',
        };
    }
}
