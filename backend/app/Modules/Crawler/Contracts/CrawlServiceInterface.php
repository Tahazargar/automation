<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Contracts;

use App\Modules\Crawler\Data\CrawlItemData;
use App\Modules\Crawler\Data\CrawlServiceConfig;
use App\Modules\Crawler\Data\FetchRequest;
use App\Modules\Crawler\Data\FetchResponse;
use App\Modules\Crawler\Data\PersistResult;
use App\Modules\Crawler\Models\CrawlRun;

interface CrawlServiceInterface
{
    public function key(): string;

    public function name(): string;

    public function defaultDriver(): string;

    /**
     * Cron expression applied when the service is first synced to the
     * database. Null means "no automatic runs until configured".
     */
    public function defaultSchedule(): ?string;

    /**
     * @return array<int, FetchRequest>
     */
    public function targets(CrawlServiceConfig $config): array;

    /**
     * @return array<int, CrawlItemData>
     */
    public function parse(FetchResponse $response, CrawlServiceConfig $config): array;

    /**
     * @param  array<int, CrawlItemData>  $items
     */
    public function persist(array $items, CrawlRun $run): PersistResult;

    public function afterRun(CrawlRun $run): void;
}
