<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Models;

use App\Modules\Crawler\Enums\CrawlRunStatus;
use App\Modules\Crawler\Enums\CrawlTrigger;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $service_key
 * @property string $service_name
 * @property CrawlTrigger $trigger
 * @property string $driver
 * @property CrawlRunStatus $status
 * @property int $targets_total
 * @property int $targets_processed
 * @property int $items_found
 * @property int $items_new
 * @property int $items_updated
 * @property int $errors_count
 * @property string|null $error_message
 * @property array<string, mixed>|null $settings
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $finished_at
 * @property int|null $duration_ms
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'service_key',
    'service_name',
    'trigger',
    'driver',
    'status',
    'targets_total',
    'targets_processed',
    'items_found',
    'items_new',
    'items_updated',
    'errors_count',
    'error_message',
    'settings',
    'started_at',
    'finished_at',
    'duration_ms',
])]
class CrawlRun extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'trigger' => CrawlTrigger::class,
            'status' => CrawlRunStatus::class,
            'settings' => 'array',
            'started_at' => 'immutable_datetime',
            'finished_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return HasMany<CrawlRunLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(CrawlRunLog::class);
    }

    /**
     * @return HasMany<CrawlItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(CrawlItem::class, 'last_run_id');
    }

    /**
     * @param  Builder<CrawlRun>  $query
     * @return Builder<CrawlRun>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', CrawlRunStatus::activeValues());
    }

    public function isActive(): bool
    {
        return ! $this->status->isFinished();
    }
}
