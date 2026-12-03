<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Contracts;

interface RequestThrottleInterface
{
    public function waitFor(string $domain): void;

    public function randomDelayMs(): int;
}
