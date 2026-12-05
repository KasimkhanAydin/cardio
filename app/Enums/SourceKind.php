<?php

namespace App\Enums;

/** Что собирает источник. */
enum SourceKind: string
{
    case Protocols = 'protocols';
    case LegalActs = 'legal_acts';

    public function label(): string
    {
        return match ($this) {
            self::Protocols => 'Клинические протоколы',
            self::LegalActs => 'Нормативные правовые акты',
        };
    }
}
