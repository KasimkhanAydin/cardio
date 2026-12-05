<?php

namespace App\Models;

use App\Enums\SourceItemStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Одна ссылка на документ, найденная на сайте-источнике.
 */
class SourceItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => SourceItemStatus::class,
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'last_fetched_at' => 'datetime',
        ];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    /** Протокол или НПА, к которому привязан документ. */
    public function item(): MorphTo
    {
        return $this->morphTo();
    }
}
