<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $service_key
 * @property string $unique_key
 * @property array<string, mixed> $payload
 * @property string|null $source_url
 * @property CarbonImmutable $first_seen_at
 * @property CarbonImmutable $last_seen_at
 * @property int|null $last_run_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'service_key',
    'unique_key',
    'payload',
    'source_url',
    'first_seen_at',
    'last_seen_at',
    'last_run_id',
])]
class CrawlItem extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'first_seen_at' => 'immutable_datetime',
            'last_seen_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<CrawlRun, $this>
     */
    public function lastRun(): BelongsTo
    {
        return $this->belongsTo(CrawlRun::class, 'last_run_id');
    }
}
