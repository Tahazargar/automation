<?php

declare(strict_types=1);

namespace Tests\Support\Crawler;

use App\Modules\Crawler\Contracts\Sleeper;

final class FakeSleeper implements Sleeper
{
    /** @var array<int, int> */
    public array $sleeps = [];

    public function sleep(int $milliseconds): void
    {
        $this->sleeps[] = $milliseconds;
    }

    public function total(): int
    {
        return array_sum($this->sleeps);
    }
}
