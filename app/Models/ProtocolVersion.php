<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Конкретный документ протокола из конкретного источника (одна редакция).
 */
class ProtocolVersion extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    /** Текст бывает очень большим — не тянем его в JSON/массивы без необходимости. */
    protected $hidden = ['text'];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'approved_at' => 'date',
            'fetched_at' => 'datetime',
            'is_archived' => 'boolean',
            'meta' => 'array',
        ];
    }

    public function protocol(): BelongsTo
    {
        return $this->belongsTo(Protocol::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    public function sourceItem(): BelongsTo
    {
        return $this->belongsTo(SourceItem::class);
    }

    public function isCurrent(): bool
    {
        return $this->protocol?->current_version_id === $this->id;
    }
}
