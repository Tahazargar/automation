<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Fetchers;

final class RetryPolicy
{
    /**
     * @param  array<int, int>  $retryStatuses
     */
    public function __construct(
        public readonly int $maxAttempts,
        public readonly int $baseDelayMs,
        public readonly float $multiplier,
        public readonly int $maxDelayMs,
        public readonly array $retryStatuses,
    ) {}

    public static function fromConfig(): self
    {
        /** @var array{max_attempts: int, base_delay_ms: int, multiplier: float, max_delay_ms: int, retry_statuses: array<int, int>} $config */
        $config = config('crawler.retry');

        return new self(
            maxAttempts: max(1, $config['max_attempts']),
            baseDelayMs: max(0, $config['base_delay_ms']),
            multiplier: max(1.0, $config['multiplier']),
            maxDelayMs: max(0, $config['max_delay_ms']),
            retryStatuses: $config['retry_statuses'],
        );
    }

    public function delayForAttempt(int $attempt): int
    {
        $delay = $this->baseDelayMs * ($this->multiplier ** max(0, $attempt - 1));

        return (int) min($this->maxDelayMs, $delay);
    }
}
