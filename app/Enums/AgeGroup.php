<?php

namespace App\Enums;

enum AgeGroup: string
{
    case Adult = 'adult';
    case Child = 'child';
    case All = 'all';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::Adult => 'Взрослые',
            self::Child => 'Дети',
            self::All => 'Взрослые и дети',
            self::Unknown => 'Не указано',
        };
    }
}
