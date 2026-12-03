<?php

declare(strict_types=1);

namespace App\Modules\Services\Registry;

use App\Modules\Crawler\Contracts\CrawlServiceInterface;
use App\Modules\Crawler\Contracts\CrawlServiceResolverInterface;
use App\Support\Api\ApiErrorCode;
use App\Support\Exceptions\ApiException;

final class CrawlServiceRegistry implements CrawlServiceResolverInterface
{
    /** @var array<string, CrawlServiceInterface> */
    private array $services = [];

    public function register(CrawlServiceInterface $service): void
    {
        $this->services[$service->key()] = $service;
    }

    public function has(string $key): bool
    {
        return isset($this->services[$key]);
    }

    public function get(string $key): CrawlServiceInterface
    {
        if (! $this->has($key)) {
            throw new ApiException(
                "Crawl service [{$key}] is not registered.",
                ApiErrorCode::NotFound,
                404,
            );
        }

        return $this->services[$key];
    }

    /**
     * @return array<string, CrawlServiceInterface>
     */
    public function all(): array
    {
        return $this->services;
    }
}
