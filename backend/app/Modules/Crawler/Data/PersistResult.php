<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Data;

final class PersistResult
{
    public function __construct(
        public readonly int $newCount,
        public readonly int $updatedCount,
    ) {}

    public function total(): int
    {
        return $this->newCount + $this->updatedCount;
    }
}
