<?php

namespace App\Enums;

enum LegalActType: string
{
    case Code = 'code';
    case Law = 'law';
    case Order = 'order';
    case Standard = 'standard';
    case Rules = 'rules';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Code => 'Кодекс',
            self::Law => 'Закон',
            self::Order => 'Приказ',
            self::Standard => 'Стандарт',
            self::Rules => 'Правила',
            self::Other => 'Другое',
        };
    }
}
