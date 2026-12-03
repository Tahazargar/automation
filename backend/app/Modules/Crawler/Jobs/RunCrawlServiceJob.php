<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Jobs;

use App\Modules\Crawler\Enums\CrawlRunStatus;
use App\Modules\Crawler\Models\CrawlRun;
use App\Modules\Crawler\Services\CrawlRunner;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

final class RunCrawlServiceJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public int $timeout = 900;

    public function __construct(public readonly int $runId)
    {
        $this->onQueue((string) config('crawler.queues.crawling'));
    }

    public function handle(CrawlRunner $runner): void
    {
        $run = CrawlRun::query()->find($this->runId);

        if ($run === null || $run->status !== CrawlRunStatus::Pending) {
            return;
        }

        $runner->run($run);
    }

    public function failed(?Throwable $exception): void
    {
        $run = CrawlRun::query()->find($this->runId);

        if ($run === null || $run->status->isFinished()) {
            return;
        }

        $run->update([
            'status' => CrawlRunStatus::Failed,
            'error_message' => $exception?->getMessage(),
            'finished_at' => now(),
        ]);
    }
}
