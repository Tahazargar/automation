<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $crawl_run_id
 * @property string $level
 * @property string $message
 * @property array<string, mixed>|null $context
 * @property CarbonImmutable|null $created_at
 */
#[Fillable(['crawl_run_id', 'level', 'message', 'context', 'created_at'])]
class CrawlRunLog extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'context' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<CrawlRun, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(CrawlRun::class, 'crawl_run_id');
    }
}
