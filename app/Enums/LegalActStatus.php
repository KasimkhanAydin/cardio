<?php

namespace App\Enums;

enum LegalActStatus: string
{
    case Active = 'active';
    case Expired = 'expired';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Действует',
            self::Expired => 'Утратил силу',
            self::Unknown => 'Статус не определён',
        };
    }
}
