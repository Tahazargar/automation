<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Data;

use App\Modules\Crawler\Models\CrawlRun;
use Spatie\LaravelData\Data;

final class CrawlRunData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $serviceKey,
        public readonly string $serviceName,
        public readonly string $trigger,
        public readonly string $driver,
        public readonly string $status,
        public readonly int $targetsTotal,
        public readonly int $targetsProcessed,
        public readonly int $itemsFound,
        public readonly int $itemsNew,
        public readonly int $itemsUpdated,
        public readonly int $errorsCount,
        public readonly ?string $errorMessage,
        public readonly ?string $startedAt,
        public readonly ?string $finishedAt,
        public readonly ?int $durationMs,
        public readonly string $createdAt,
    ) {}

    public static function fromModel(CrawlRun $run): self
    {
        return new self(
            id: $run->id,
            serviceKey: $run->service_key,
            serviceName: $run->service_name,
            trigger: $run->trigger->value,
            driver: $run->driver,
            status: $run->status->value,
            targetsTotal: $run->targets_total,
            targetsProcessed: $run->targets_processed,
            itemsFound: $run->items_found,
            itemsNew: $run->items_new,
            itemsUpdated: $run->items_updated,
            errorsCount: $run->errors_count,
            errorMessage: $run->error_message,
            startedAt: $run->started_at?->toIso8601String(),
            finishedAt: $run->finished_at?->toIso8601String(),
            durationMs: $run->duration_ms,
            createdAt: $run->created_at?->toIso8601String() ?? '',
        );
    }
}
