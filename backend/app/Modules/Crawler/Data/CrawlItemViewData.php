<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Data;

use App\Modules\Crawler\Models\CrawlItem;
use Spatie\LaravelData\Data;

final class CrawlItemViewData extends Data
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly int $id,
        public readonly string $serviceKey,
        public readonly string $uniqueKey,
        public readonly array $payload,
        public readonly ?string $sourceUrl,
        public readonly ?string $firstSeenAt,
        public readonly ?string $lastSeenAt,
    ) {}

    public static function fromModel(CrawlItem $item): self
    {
        return new self(
            id: $item->id,
            serviceKey: $item->service_key,
            uniqueKey: $item->unique_key,
            payload: is_array($item->payload) ? $item->payload : [],
            sourceUrl: $item->source_url,
            firstSeenAt: $item->first_seen_at?->toIso8601String(),
            lastSeenAt: $item->last_seen_at?->toIso8601String(),
        );
    }
}
