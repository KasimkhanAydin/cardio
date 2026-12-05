<?php

namespace App\Models;

use App\Enums\ScrapeRunStatus;
use App\Enums\SourceKind;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Сайт-источник протоколов или НПА.
 */
class Source extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'kind' => SourceKind::class,
            'last_status' => ScrapeRunStatus::class,
            'priority' => 'integer',
            'is_official' => 'boolean',
            'is_active' => 'boolean',
            'last_run_at' => 'datetime',
            'last_success_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(SourceItem::class);
    }

    public function scrapeRuns(): HasMany
    {
        return $this->hasMany(ScrapeRun::class);
    }

    public function latestScrapeRun(): HasOne
    {
        return $this->hasOne(ScrapeRun::class)->latestOfMany('started_at');
    }

    public function protocolVersions(): HasMany
    {
        return $this->hasMany(ProtocolVersion::class);
    }

    public function legalActs(): HasMany
    {
        return $this->hasMany(LegalAct::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeOfKind(Builder $query, SourceKind $kind): void
    {
        $query->where('kind', $kind->value);
    }
}
