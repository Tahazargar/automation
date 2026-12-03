<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Contracts;

interface FetcherFactoryInterface
{
    public function make(?string $driver = null): FetcherInterface;
}
