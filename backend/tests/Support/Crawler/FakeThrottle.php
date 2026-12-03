<?php

declare(strict_types=1);

namespace Tests\Support\Crawler;

use App\Modules\Crawler\Contracts\RequestThrottleInterface;

final class FakeThrottle implements RequestThrottleInterface
{
    /** @var array<int, string> */
    public array $domains = [];

    public function __construct(private readonly int $delayMs = 0) {}

    public function waitFor(string $domain): void
    {
        $this->domains[] = $domain;
    }

    public function randomDelayMs(): int
    {
        return $this->delayMs;
    }
}
