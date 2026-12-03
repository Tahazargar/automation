<?php

declare(strict_types=1);

namespace App\Modules\Services\Data;

use App\Modules\Services\Models\CrawlService;
use Spatie\LaravelData\Data;

final class CrawlServiceData extends Data
{
    /**
     * @param  array<string, mixed>  $settings
     */
    public function __construct(
        public readonly int $id,
        public readonly string $key,
        public readonly string $name,
        public readonly string $driver,
        public readonly ?string $schedule,
        public readonly bool $enabled,
        public readonly array $settings,
        public readonly ?string $lastSyncedAt,
    ) {}

    public static function fromModel(CrawlService $service): self
    {
        return new self(
            id: $service->id,
            key: $service->key,
            name: $service->name,
            driver: $service->driver,
            schedule: $service->schedule,
            enabled: $service->enabled,
            settings: is_array($service->settings) ? $service->settings : [],
            lastSyncedAt: $service->last_synced_at?->toIso8601String(),
        );
    }
}
