<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Events;

use App\Modules\Crawler\Models\CrawlRun;

/**
 * Emitted whenever a crawl run reaches a terminal state. Other modules (e.g.
 * notifications) can react without the crawler engine knowing about them.
 */
final class CrawlRunFinished
{
    public function __construct(public readonly CrawlRun $run) {}
}
