<?php

namespace App\Enums;

enum ProtocolType: string
{
    case DiagnosisTreatment = 'diagnosis_treatment';
    case Intervention = 'intervention';
    case Rehabilitation = 'rehabilitation';
    case Guideline = 'guideline';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::DiagnosisTreatment => 'Диагностика и лечение',
            self::Intervention => 'Оперативное и диагностическое вмешательство',
            self::Rehabilitation => 'Медицинская реабилитация',
            self::Guideline => 'Клиническое руководство',
            self::Other => 'Другое',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::DiagnosisTreatment => 'Лечение',
            self::Intervention => 'Вмешательство',
            self::Rehabilitation => 'Реабилитация',
            self::Guideline => 'Руководство',
            self::Other => 'Другое',
        };
    }
}
