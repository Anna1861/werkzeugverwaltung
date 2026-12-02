<?php

namespace App\Enums;

enum UserRole: string
{
    case Monteur = 'monteur';
    case Lager = 'lager';
    case Pruefer = 'pruefer';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Monteur => 'Monteur',
            self::Lager => 'Lager',
            self::Pruefer => 'Prüftechnik/Büro',
            self::Admin => 'Administrator',
        };
    }
}
