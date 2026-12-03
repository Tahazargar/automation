<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Fetchers;

use App\Modules\Crawler\Contracts\FetcherInterface;
use App\Modules\Crawler\Contracts\Sleeper;
use App\Modules\Crawler\Data\FetchRequest;
use App\Modules\Crawler\Data\FetchResponse;
use App\Modules\Crawler\Exceptions\FetchFailedException;

final class RetryingFetcher implements FetcherInterface
{
    public function __construct(
        private readonly FetcherInterface $inner,
        private readonly RetryPolicy $policy,
        private readonly Sleeper $sleeper,
    ) {}

    public function driver(): string
    {
        return $this->inner->driver();
    }

    public function fetch(FetchRequest $request): FetchResponse
    {
        $attempt = 1;

        while (true) {
            try {
                $response = $this->inner->fetch($request);
            } catch (FetchFailedException $exception) {
                if ($attempt >= $this->policy->maxAttempts) {
                    throw $exception;
                }

                $this->sleeper->sleep($this->policy->delayForAttempt($attempt));
                $attempt++;

                continue;
            }

            if ($response->isSuccessful()) {
                return $response;
            }

            $retryable = in_array($response->status, $this->policy->retryStatuses, true);

            if (! $retryable || $attempt >= $this->policy->maxAttempts) {
                throw new FetchFailedException(
                    "Request to {$request->url} failed with HTTP {$response->status}.",
                    $response,
                );
            }

            $this->sleeper->sleep($this->policy->delayForAttempt($attempt));
            $attempt++;
        }
    }
}
