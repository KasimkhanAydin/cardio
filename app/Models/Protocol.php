<?php

namespace App\Models;

use App\Enums\AgeGroup;
use App\Enums\ProtocolStatus;
use App\Enums\ProtocolType;
use App\Models\Concerns\HasSlugAndNormalizedTitle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Карточка клинического протокола. Один протокол — одна карточка,
 * даже если он опубликован на нескольких сайтах; документы из источников — в versions().
 */
class Protocol extends Model
{
    use HasFactory, HasSlugAndNormalizedTitle;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => ProtocolType::class,
            'age_group' => AgeGroup::class,
            'status' => ProtocolStatus::class,
            'year' => 'integer',
            'approved_at' => 'date',
            'first_seen_at' => 'datetime',
            'last_checked_at' => 'datetime',
        ];
    }

    public function nosologyGroup(): BelongsTo
    {
        return $this->belongsTo(NosologyGroup::class);
    }

    /** Все документы из источников. */
    public function versions(): HasMany
    {
        return $this->hasMany(ProtocolVersion::class);
    }

    /** Документы из источников, новые сверху (для истории версий). */
    public function versionsLatestFirst(): HasMany
    {
        return $this->versions()
            ->orderByDesc('year')
            ->orderByDesc('fetched_at')
            ->orderByDesc('id');
    }

    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(ProtocolVersion::class, 'current_version_id');
    }

    public function icdCodes(): BelongsToMany
    {
        return $this->belongsToMany(IcdCode::class);
    }

    public function legalActs(): BelongsToMany
    {
        return $this->belongsToMany(LegalAct::class);
    }

    public function sourceItems(): MorphMany
    {
        return $this->morphMany(SourceItem::class, 'item');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', ProtocolStatus::Active->value);
    }

    public function isActive(): bool
    {
        return $this->status === ProtocolStatus::Active;
    }
}
