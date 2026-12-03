<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Services;

use App\Modules\Crawler\Contracts\CrawlServiceResolverInterface;
use App\Modules\Crawler\Contracts\FetcherFactoryInterface;
use App\Modules\Crawler\Contracts\RequestThrottleInterface;
use App\Modules\Crawler\Contracts\Sleeper;
use App\Modules\Crawler\Data\CrawlServiceConfig;
use App\Modules\Crawler\Enums\CrawlRunStatus;
use App\Modules\Crawler\Events\CrawlRunFinished;
use App\Modules\Crawler\Logging\CrawlRunLogger;
use App\Modules\Crawler\Models\CrawlRun;
use Throwable;

/**
 * Executes one crawl run: throttles per domain, fetches with retries, hands
 * responses to the service for parsing/persistence, and records everything.
 */
final class CrawlRunner
{
    public function __construct(
        private readonly CrawlServiceResolverInterface $services,
        private readonly FetcherFactoryInterface $fetchers,
        private readonly RequestThrottleInterface $throttle,
        private readonly Sleeper $sleeper,
        private readonly CrawlRunLogger $logger,
    ) {}

    public function run(CrawlRun $run): void
    {
        $startedAt = microtime(true);
        $processed = 0;
        $errors = 0;
        $found = 0;
        $new = 0;
        $updated = 0;

        $run->update([
            'status' => CrawlRunStatus::Running,
            'started_at' => now(),
        ]);
        $this->logger->info($run, 'Crawl run started.', ['driver' => $run->driver]);

        try {
            $service = $this->services->get($run->service_key);
            $config = CrawlServiceConfig::fromRun($run);
            $fetcher = $this->fetchers->make($run->driver);
            $targets = $service->targets($config);
            $run->update(['targets_total' => count($targets)]);

            $consecutiveFailures = 0;
            $aborted = false;

            /** @var array{consecutive: int, error_rate: float, min_requests: int} $threshold */
            $threshold = config('crawler.failure_threshold');

            foreach ($targets as $index => $request) {
                if ($this->shouldAbort($processed, $errors, $consecutiveFailures, $threshold)) {
                    $aborted = true;
                    $this->logger->warning($run, 'Failure threshold reached; aborting run.', [
                        'processed' => $processed,
                        'errors' => $errors,
                        'consecutive_failures' => $consecutiveFailures,
                    ]);

                    break;
                }

                $this->throttle->waitFor($request->domain());

                try {
                    $response = $fetcher->fetch($request);
                    $items = $service->parse($response, $config);
                    $result = $service->persist($items, $run);

                    $found += count($items);
                    $new += $result->newCount;
                    $updated += $result->updatedCount;
                    $consecutiveFailures = 0;

                    $this->logger->info($run, 'Target crawled.', [
                        'url' => $request->url,
                        'status' => $response->status,
                        'items' => count($items),
                        'new' => $result->newCount,
                        'updated' => $result->updatedCount,
                    ]);
                } catch (Throwable $exception) {
                    $errors++;
                    $consecutiveFailures++;

                    $this->logger->error($run, 'Target failed.', [
                        'url' => $request->url,
                        'error' => $exception->getMessage(),
                    ]);
                }

                $processed++;
                $run->update([
                    'targets_processed' => $processed,
                    'items_found' => $found,
                    'items_new' => $new,
                    'items_updated' => $updated,
                    'errors_count' => $errors,
                ]);

                if ($index < count($targets) - 1) {
                    $this->sleeper->sleep($this->throttle->randomDelayMs());
                }
            }

            try {
                $service->afterRun($run);
            } catch (Throwable $exception) {
                $this->logger->warning($run, 'afterRun hook failed.', [
                    'error' => $exception->getMessage(),
                ]);
            }

            $status = match (true) {
                $aborted => CrawlRunStatus::Aborted,
                $errors > 0 && $errors === $processed => CrawlRunStatus::Failed,
                default => CrawlRunStatus::Completed,
            };

            $this->finish($run, $status, $startedAt, $processed, $found, $new, $updated, $errors);
        } catch (Throwable $exception) {
            $this->logger->error($run, 'Crawl run crashed.', [
                'error' => $exception->getMessage(),
            ]);

            $this->finish(
                $run,
                CrawlRunStatus::Failed,
                $startedAt,
                $processed,
                $found,
                $new,
                $updated,
                $errors,
                $exception->getMessage(),
            );
        }
    }

    /**
     * @param  array{consecutive: int, error_rate: float, min_requests: int}  $threshold
     */
    private function shouldAbort(int $processed, int $errors, int $consecutiveFailures, array $threshold): bool
    {
        if ($consecutiveFailures >= max(1, $threshold['consecutive'])) {
            return true;
        }

        $minRequests = max(1, $threshold['min_requests']);

        return $processed >= $minRequests
            && ($errors / $processed) > $threshold['error_rate'];
    }

    private function finish(
        CrawlRun $run,
        CrawlRunStatus $status,
        float $startedAt,
        int $processed,
        int $found,
        int $new,
        int $updated,
        int $errors,
        ?string $errorMessage = null,
    ): void {
        $run->update([
            'status' => $status,
            'targets_processed' => $processed,
            'items_found' => $found,
            'items_new' => $new,
            'items_updated' => $updated,
            'errors_count' => $errors,
            'error_message' => $errorMessage,
            'finished_at' => now(),
            'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
        ]);

        $this->logger->info($run, 'Crawl run finished.', [
            'status' => $status->value,
            'processed' => $processed,
            'errors' => $errors,
        ]);

        event(new CrawlRunFinished($run));
    }
}
