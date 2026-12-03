<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Politeness;

use App\Modules\Crawler\Contracts\Sleeper;

final class SystemSleeper implements Sleeper
{
    public function sleep(int $milliseconds): void
    {
        if ($milliseconds > 0) {
            usleep($milliseconds * 1000);
        }
    }
}
