<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Jobs;

use App\Modules\Crawler\Models\CrawlRun;
use App\Modules\Notifications\Services\CrawlRunNotifier;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

final class SendCrawlRunNotificationJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    public function __construct(public readonly int $runId)
    {
        $this->onQueue((string) config('crawler.queues.notifications'));
    }

    public function handle(CrawlRunNotifier $notifier): void
    {
        $run = CrawlRun::query()->find($this->runId);

        if ($run === null || $run->items_new < 1) {
            return;
        }

        $notifier->notify($run);
    }
}
