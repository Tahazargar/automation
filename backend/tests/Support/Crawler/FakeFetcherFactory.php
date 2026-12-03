<?php

declare(strict_types=1);

namespace Tests\Support\Crawler;

use App\Modules\Crawler\Contracts\FetcherFactoryInterface;
use App\Modules\Crawler\Contracts\FetcherInterface;

final class FakeFetcherFactory implements FetcherFactoryInterface
{
    public function __construct(private readonly FetcherInterface $fetcher) {}

    public function make(?string $driver = null): FetcherInterface
    {
        return $this->fetcher;
    }
}
