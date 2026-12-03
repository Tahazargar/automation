<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Contracts;

interface Sleeper
{
    public function sleep(int $milliseconds): void;
}
