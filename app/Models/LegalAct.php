<?php

namespace App\Models;

use App\Enums\LegalActStatus;
use App\Enums\LegalActType;
use App\Models\Concerns\HasSlugAndNormalizedTitle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Нормативный правовой акт (приказ, стандарт, кодекс).
 */
class LegalAct extends Model
{
    use HasFactory, HasSlugAndNormalizedTitle;

    protected $guarded = ['id'];

    protected $hidden = ['text'];

    protected function casts(): array
    {
        return [
            'act_type' => LegalActType::class,
            'status' => LegalActStatus::class,
            'adopted_at' => 'date',
            'amended_at' => 'date',
            'first_seen_at' => 'datetime',
            'last_checked_at' => 'datetime',
            'is_demo' => 'boolean',
        ];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(Source::class);
    }

    public function protocols(): BelongsToMany
    {
        return $this->belongsToMany(Protocol::class);
    }

    public function sourceItems(): MorphMany
    {
        return $this->morphMany(SourceItem::class, 'item');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', LegalActStatus::Active->value);
    }
}
