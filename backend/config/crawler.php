<?php

declare(strict_types=1);
use App\Modules\Crawler\Fetchers\BrowserFetcher;
use App\Modules\Crawler\Fetchers\HttpFetcher;

return [
    'default_driver' => env('CRAWLER_DEFAULT_DRIVER', 'http'),

    'user_agent' => env(
        'CRAWLER_USER_AGENT',
        'CrawlerPlatformBot/1.0 (+https://example.com/bot)',
    ),

    'timeout' => (int) env('CRAWLER_TIMEOUT', 20),
    'connect_timeout' => (int) env('CRAWLER_CONNECT_TIMEOUT', 10),

    /*
    |--------------------------------------------------------------------------
    | Retries
    |--------------------------------------------------------------------------
    |
    | Exponential backoff applied by the RetryingFetcher decorator. Only the
    | statuses below are retried; other 4xx responses fail immediately.
    |
    */
    'retry' => [
        'max_attempts' => (int) env('CRAWLER_MAX_ATTEMPTS', 3),
        'base_delay_ms' => (int) env('CRAWLER_RETRY_BASE_DELAY_MS', 500),
        'multiplier' => (float) env('CRAWLER_RETRY_MULTIPLIER', 2),
        'max_delay_ms' => (int) env('CRAWLER_RETRY_MAX_DELAY_MS', 8000),
        'retry_statuses' => [429, 500, 502, 503, 504],
    ],

    /*
    |--------------------------------------------------------------------------
    | Politeness
    |--------------------------------------------------------------------------
    |
    | Per-domain request budget plus a random delay between requests. The
    | concurrency of a service is bounded by its queue workers and by the
    | "one active run per service" rule enforced when a run is started.
    |
    */
    'politeness' => [
        'requests_per_minute' => (int) env('CRAWLER_REQUESTS_PER_MINUTE', 10),
        'min_delay_ms' => (int) env('CRAWLER_MIN_DELAY_MS', 800),
        'max_delay_ms' => (int) env('CRAWLER_MAX_DELAY_MS', 2500),
    ],

    /*
    |--------------------------------------------------------------------------
    | Failure thresholds
    |--------------------------------------------------------------------------
    |
    | Abort a run when too many targets fail in a row, or when the error rate
    | exceeds the limit after a minimum number of requests.
    |
    */
    'failure_threshold' => [
        'consecutive' => (int) env('CRAWLER_FAILURE_CONSECUTIVE', 5),
        'error_rate' => (float) env('CRAWLER_FAILURE_ERROR_RATE', 0.5),
        'min_requests' => (int) env('CRAWLER_FAILURE_MIN_REQUESTS', 10),
    ],

    'drivers' => [
        'http' => HttpFetcher::class,
        'browser' => BrowserFetcher::class,
    ],

    'browser' => [
        'node_binary' => env('CRAWLER_BROWSER_NODE_BINARY', 'node'),
        'script' => env('CRAWLER_BROWSER_SCRIPT', base_path('docker/browser/fetch.mjs')),
        'timeout' => (int) env('CRAWLER_BROWSER_TIMEOUT', 45),
    ],

    'queues' => [
        'crawling' => env('CRAWLER_QUEUE', 'crawling'),
        'notifications' => env('NOTIFICATIONS_QUEUE', 'notifications'),
        'exports' => env('EXPORTS_QUEUE', 'exports'),
    ],
];
