<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Fetchers;

use App\Modules\Crawler\Contracts\FetcherFactoryInterface;
use App\Modules\Crawler\Contracts\FetcherInterface;
use App\Modules\Crawler\Contracts\Sleeper;
use App\Support\Api\ApiErrorCode;
use App\Support\Exceptions\ApiException;
use Illuminate\Contracts\Container\Container;

final class FetcherFactory implements FetcherFactoryInterface
{
    public function __construct(private readonly Container $container) {}

    public function make(?string $driver = null): FetcherInterface
    {
        $driver ??= (string) config('crawler.default_driver');
        $class = config("crawler.drivers.{$driver}");

        if (! is_string($class) || ! class_exists($class)) {
            throw new ApiException("Unknown fetcher driver [{$driver}].", ApiErrorCode::BadRequest, 400);
        }

        $fetcher = $this->container->make($class);

        if (! $fetcher instanceof FetcherInterface) {
            throw new ApiException("Fetcher driver [{$driver}] is invalid.", ApiErrorCode::ServerError, 500);
        }

        return new RetryingFetcher(
            $fetcher,
            RetryPolicy::fromConfig(),
            $this->container->make(Sleeper::class),
        );
    }
}
