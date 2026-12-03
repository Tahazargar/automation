<?php

declare(strict_types=1);

namespace Tests\Support\Crawler;

use App\Modules\Crawler\Contracts\FetcherInterface;
use App\Modules\Crawler\Data\FetchRequest;
use App\Modules\Crawler\Data\FetchResponse;
use App\Modules\Crawler\Exceptions\FetchFailedException;
use Throwable;

final class FakeFetcher implements FetcherInterface
{
    /** @var array<int, FetchRequest> */
    public array $requests = [];

    /** @var array<int, FetchResponse|Throwable> */
    private array $responses;

    /**
     * @param  array<int, FetchResponse|Throwable>  $responses
     */
    public function __construct(array $responses = [], private readonly string $driver = 'http')
    {
        $this->responses = $responses;
    }

    public function driver(): string
    {
        return $this->driver;
    }

    public function fetch(FetchRequest $request): FetchResponse
    {
        $this->requests[] = $request;
        $next = array_shift($this->responses);

        if ($next === null) {
            throw new FetchFailedException('FakeFetcher response queue exhausted.');
        }

        if ($next instanceof Throwable) {
            throw $next;
        }

        return $next;
    }
}
