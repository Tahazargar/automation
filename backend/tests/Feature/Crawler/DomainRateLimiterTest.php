<?php

declare(strict_types=1);

use App\Modules\Crawler\Contracts\Sleeper;
use App\Modules\Crawler\Politeness\DomainRateLimiter;
use Tests\Support\Crawler\FakeSleeper;

it('returns a random delay within the configured range', function (): void {
    config(['crawler.politeness.min_delay_ms' => 100, 'crawler.politeness.max_delay_ms' => 200]);
    $limiter = new DomainRateLimiter(new FakeSleeper);

    foreach (range(1, 20) as $iteration) {
        $delay = $limiter->randomDelayMs();
        expect($delay)->toBeGreaterThanOrEqual(100)->toBeLessThanOrEqual(200);
    }
});

it('does not wait while the domain is under its request budget', function (): void {
    config(['crawler.politeness.requests_per_minute' => 10]);
    $sleeper = new FakeSleeper;
    $limiter = new DomainRateLimiter($sleeper);

    $limiter->waitFor('example.com');
    $limiter->waitFor('example.com');

    expect($sleeper->sleeps)->toBe([]);
});

it('waits once the per-domain budget is exhausted', function (): void {
    config(['crawler.politeness.requests_per_minute' => 1]);

    $sleeper = new class implements Sleeper
    {
        public int $calls = 0;

        public function sleep(int $milliseconds): void
        {
            $this->calls++;

            if ($this->calls > 1) {
                throw new RuntimeException('stop');
            }
        }
    };

    $limiter = new DomainRateLimiter($sleeper);
    $limiter->waitFor('throttle.example.com');

    expect(fn () => $limiter->waitFor('throttle.example.com'))
        ->toThrow(RuntimeException::class);

    expect($sleeper->calls)->toBeGreaterThanOrEqual(2);
});
