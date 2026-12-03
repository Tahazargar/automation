<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Data;

use App\Modules\Crawler\Models\CrawlRun;

final class CrawlServiceConfig
{
    /**
     * @param  array<string, mixed>  $settings
     */
    public function __construct(
        public readonly string $key,
        public readonly string $driver,
        public readonly array $settings = [],
    ) {}

    public static function fromRun(CrawlRun $run): self
    {
        return new self(
            key: $run->service_key,
            driver: $run->driver,
            settings: is_array($run->settings) ? $run->settings : [],
        );
    }
}
