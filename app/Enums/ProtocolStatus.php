<?php

namespace App\Enums;

enum ProtocolStatus: string
{
    /** Действующая версия есть в источнике. */
    case Active = 'active';

    /** Вышла более новая версия этого протокола. */
    case Outdated = 'outdated';

    /** Протокол пропал из всех источников — нужно проверить, не отменён ли он. */
    case MissingInSource = 'missing_in_source';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Действует',
            self::Outdated => 'Устарел',
            self::MissingInSource => 'Не найден в источнике',
        };
    }
}
