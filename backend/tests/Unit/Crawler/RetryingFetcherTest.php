<?php

declare(strict_types=1);

use App\Modules\Crawler\Data\FetchRequest;
use App\Modules\Crawler\Data\FetchResponse;
use App\Modules\Crawler\Exceptions\FetchFailedException;
use App\Modules\Crawler\Fetchers\RetryingFetcher;
use App\Modules\Crawler\Fetchers\RetryPolicy;
use Tests\Support\Crawler\FakeFetcher;
use Tests\Support\Crawler\FakeSleeper;

function retryPolicy(int $maxAttempts = 3): RetryPolicy
{
    return new RetryPolicy($maxAttempts, 100, 2.0, 1000, [429, 500, 503]);
}

function fetchResponse(int $status, string $url = 'https://example.com/page'): FetchResponse
{
    return new FetchResponse(url: $url, status: $status, body: 'body');
}

it('returns a successful response without sleeping', function (): void {
    $inner = new FakeFetcher([fetchResponse(200)]);
    $sleeper = new FakeSleeper;
    $fetcher = new RetryingFetcher($inner, retryPolicy(), $sleeper);

    $response = $fetcher->fetch(new FetchRequest('https://example.com/page'));

    expect($response->status)->toBe(200)
        ->and($inner->requests)->toHaveCount(1)
        ->and($sleeper->sleeps)->toBe([]);
});

it('retries retryable statuses and then succeeds', function (): void {
    $inner = new FakeFetcher([fetchResponse(503), fetchResponse(200)]);
    $sleeper = new FakeSleeper;
    $fetcher = new RetryingFetcher($inner, retryPolicy(), $sleeper);

    $response = $fetcher->fetch(new FetchRequest('https://example.com/page'));

    expect($response->status)->toBe(200)
        ->and($inner->requests)->toHaveCount(2)
        ->and($sleeper->sleeps)->toBe([100]);
});

it('retries connection failures and then succeeds', function (): void {
    $inner = new FakeFetcher([
        new FetchFailedException('connection reset'),
        fetchResponse(200),
    ]);
    $sleeper = new FakeSleeper;
    $fetcher = new RetryingFetcher($inner, retryPolicy(), $sleeper);

    $response = $fetcher->fetch(new FetchRequest('https://example.com/page'));

    expect($response->status)->toBe(200)
        ->and($inner->requests)->toHaveCount(2)
        ->and($sleeper->sleeps)->toBe([100]);
});

it('does not retry non-retryable statuses', function (): void {
    $inner = new FakeFetcher([fetchResponse(404)]);
    $sleeper = new FakeSleeper;
    $fetcher = new RetryingFetcher($inner, retryPolicy(), $sleeper);

    expect(fn () => $fetcher->fetch(new FetchRequest('https://example.com/page')))
        ->toThrow(FetchFailedException::class);

    expect($inner->requests)->toHaveCount(1)
        ->and($sleeper->sleeps)->toBe([]);
});

it('gives up after the maximum number of attempts with backoff', function (): void {
    $inner = new FakeFetcher([fetchResponse(500), fetchResponse(500), fetchResponse(500)]);
    $sleeper = new FakeSleeper;
    $fetcher = new RetryingFetcher($inner, retryPolicy(3), $sleeper);

    expect(fn () => $fetcher->fetch(new FetchRequest('https://example.com/page')))
        ->toThrow(FetchFailedException::class);

    expect($inner->requests)->toHaveCount(3)
        ->and($sleeper->sleeps)->toBe([100, 200]);
});
