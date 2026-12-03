<?php

declare(strict_types=1);

namespace App\Modules\Crawler\Data;

use App\Modules\Crawler\Models\CrawlRunLog;
use Spatie\LaravelData\Data;

final class CrawlRunLogData extends Data
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        public readonly int $id,
        public readonly string $level,
        public readonly string $message,
        public readonly array $context,
        public readonly ?string $createdAt,
    ) {}

    public static function fromModel(CrawlRunLog $log): self
    {
        return new self(
            id: $log->id,
            level: $log->level,
            message: $log->message,
            context: is_array($log->context) ? $log->context : [],
            createdAt: $log->created_at?->toIso8601String(),
        );
    }
}
