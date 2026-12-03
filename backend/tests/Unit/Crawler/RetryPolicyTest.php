<?php

declare(strict_types=1);

use App\Modules\Crawler\Fetchers\RetryPolicy;

it('computes exponential backoff capped at the maximum delay', function (): void {
    $policy = new RetryPolicy(
        maxAttempts: 5,
        baseDelayMs: 100,
        multiplier: 2.0,
        maxDelayMs: 500,
        retryStatuses: [500],
    );

    expect($policy->delayForAttempt(1))->toBe(100)
        ->and($policy->delayForAttempt(2))->toBe(200)
        ->and($policy->delayForAttempt(3))->toBe(400)
        ->and($policy->delayForAttempt(4))->toBe(500)
        ->and($policy->delayForAttempt(10))->toBe(500);
});

it('treats attempts below one as the first attempt', function (): void {
    $policy = new RetryPolicy(3, 250, 2.0, 8000, [503]);

    expect($policy->delayForAttempt(0))->toBe(250);
});
