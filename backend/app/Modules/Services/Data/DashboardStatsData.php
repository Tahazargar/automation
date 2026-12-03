<?php

declare(strict_types=1);

namespace App\Modules\Services\Data;

use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapOutputName(SnakeCaseMapper::class)]
final class DashboardStatsData extends Data
{
    public function __construct(
        public readonly int $servicesTotal,
        public readonly int $servicesEnabled,
        public readonly int $runsTotal,
        public readonly int $runsToday,
        public readonly int $activeRuns,
        public readonly int $itemsNewTotal,
        public readonly ?float $successRate,
    ) {}
}
