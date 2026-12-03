<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Politeness;

use App\Modules\Crawler\Contracts\RequestThrottleInterface;
use App\Modules\Crawler\Contracts\Sleeper;
use Illuminate\Support\Facades\RateLimiter;

final class DomainRateLimiter implements RequestThrottleInterface
{
    public function __construct(private readonly Sleeper $sleeper) {}

    public function waitFor(string $domain): void
    {
        $key = $this->key($domain);
        $maxAttempts = max(1, (int) config('crawler.politeness.requests_per_minute'));

        while (! RateLimiter::attempt($key, $maxAttempts, static fn (): bool => true, 60)) {
            $seconds = max(1, RateLimiter::availableIn($key));
            $this->sleeper->sleep($seconds * 1000);
        }
    }

    public function randomDelayMs(): int
    {
        $min = max(0, (int) config('crawler.politeness.min_delay_ms'));
        $max = max($min, (int) config('crawler.politeness.max_delay_ms'));

        return $min === $max ? $min : random_int($min, $max);
    }

    private function key(string $domain): string
    {
        return 'crawler:throttle:'.sha1(strtolower($domain));
    }
}
