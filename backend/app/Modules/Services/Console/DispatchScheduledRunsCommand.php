<?php

declare(strict_types=1);

namespace App\Modules\Services\Console;

use App\Modules\Crawler\Enums\CrawlTrigger;
use App\Modules\Services\Actions\StartCrawlRunAction;
use App\Modules\Services\Models\CrawlService;
use App\Support\Exceptions\ApiException;
use Carbon\CarbonImmutable;
use Cron\CronExpression;
use Illuminate\Console\Command;
use InvalidArgumentException;

final class DispatchScheduledRunsCommand extends Command
{
    protected $signature = 'crawl:dispatch-scheduled';

    protected $description = 'Dispatch runs for services whose schedule is due';

    public function handle(StartCrawlRunAction $startRun): int
    {
        $now = CarbonImmutable::now();
        $dispatched = 0;

        CrawlService::query()
            ->where('enabled', true)
            ->whereNotNull('schedule')
            ->orderBy('id')
            ->each(function (CrawlService $service) use ($startRun, $now, &$dispatched): void {
                if (! $this->isDue((string) $service->schedule, $now)) {
                    return;
                }

                try {
                    $startRun->execute($service, CrawlTrigger::Scheduled);
                    $dispatched++;
                    $this->info("Dispatched scheduled run for [{$service->key}].");
                } catch (ApiException $exception) {
                    $this->warn("Skipped [{$service->key}]: {$exception->getMessage()}");
                }
            });

        $this->info("Scheduled runs dispatched: {$dispatched}.");

        return self::SUCCESS;
    }

    private function isDue(string $expression, CarbonImmutable $now): bool
    {
        try {
            return (new CronExpression($expression))->isDue($now);
        } catch (InvalidArgumentException) {
            $this->warn("Invalid cron expression [{$expression}].");

            return false;
        }
    }
}
