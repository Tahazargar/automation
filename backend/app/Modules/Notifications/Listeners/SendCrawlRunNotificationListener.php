<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Listeners;

use App\Modules\Crawler\Events\CrawlRunFinished;
use App\Modules\Notifications\Jobs\SendCrawlRunNotificationJob;

final class SendCrawlRunNotificationListener
{
    public function handle(CrawlRunFinished $event): void
    {
        if ($event->run->items_new < 1) {
            return;
        }

        SendCrawlRunNotificationJob::dispatch($event->run->id);
    }
}
