<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Contracts;

use App\Support\Exceptions\ApiException;

interface CrawlServiceResolverInterface
{
    public function has(string $key): bool;

    /**
     * @throws ApiException
     */
    public function get(string $key): CrawlServiceInterface;
}
