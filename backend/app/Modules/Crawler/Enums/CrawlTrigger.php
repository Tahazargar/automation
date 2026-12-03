<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Enums;

enum CrawlTrigger: string
{
    case Manual = 'manual';
    case Scheduled = 'scheduled';
}
