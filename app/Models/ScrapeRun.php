<?php

namespace App\Models;

use App\Enums\ScrapeRunStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Один запуск сбора по источнику: сколько найдено, добавлено, изменено, с ошибками.
 */
class ScrapeRun extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => ScrapeRunStatus::class,
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'found' => 'integer',
            'created' => 'integer',
            'updated' => 'integer',
            'unchanged' => 'integer',
            'missing' => 'integer',
            'failed' => 'integer',
        ];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }
}
