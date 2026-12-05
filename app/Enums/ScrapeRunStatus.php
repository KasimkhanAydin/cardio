<?php

namespace App\Enums;

enum ScrapeRunStatus: string
{
    case Running = 'running';
    case Success = 'success';
    /** Сбор прошёл, но часть документов не удалось обработать. */
    case Partial = 'partial';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Running => 'Идёт',
            self::Success => 'Успешно',
            self::Partial => 'С ошибками',
            self::Failed => 'Сбой',
        };
    }
}
