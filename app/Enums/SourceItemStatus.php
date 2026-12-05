<?php

namespace App\Enums;

/** Состояние отдельного документа (ссылки) в источнике. */
enum SourceItemStatus: string
{
    case Ok = 'ok';
    /** Ссылка пропала со страницы источника при последнем сборе. */
    case Missing = 'missing';
    /** Не удалось скачать или разобрать документ. */
    case Error = 'error';
}
