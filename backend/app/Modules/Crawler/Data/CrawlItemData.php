<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Data;

use Carbon\CarbonImmutable;

final class CrawlItemData
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly string $uniqueKey,
        public readonly array $payload,
        public readonly ?string $sourceUrl = null,
        public readonly ?CarbonImmutable $crawledAt = null,
    ) {}
}
