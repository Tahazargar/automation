<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Enums;

enum CrawlRunStatus: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Completed = 'completed';
    case Failed = 'failed';
    case Aborted = 'aborted';

    public function isFinished(): bool
    {
        return in_array($this, [self::Completed, self::Failed, self::Aborted], true);
    }

    /**
     * @return array<int, string>
     */
    public static function activeValues(): array
    {
        return [self::Pending->value, self::Running->value];
    }
}
