<?php

namespace App\Enums;

enum Role: string
{
    case Eindredactie = 'eindredactie';
    case Regie = 'regie';
    case Redactie = 'redactie';
    case Dj = 'dj';
    case Nieuwslezer = 'nieuwslezer';
    case Verslaggever = 'verslaggever';

    public function label(): string
    {
        return match ($this) {
            self::Eindredactie => 'Eindredactie',
            self::Regie => 'Regie',
            self::Redactie => 'Redactie',
            self::Dj => 'DJ / presentator',
            self::Nieuwslezer => 'Nieuwslezer',
            self::Verslaggever => 'Verslaggever',
        };
    }

    /** Studio staff log in with e-mail and password; reporters use a personal link. */
    public function usesMagicLink(): bool
    {
        return $this === self::Verslaggever;
    }
}
