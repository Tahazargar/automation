<?php

declare(strict_types=1);

namespace App\Modules\Exports\Data;

use App\Modules\Exports\Enums\ExportStatus;
use App\Modules\Exports\Models\Export;
use Spatie\LaravelData\Data;

final class ExportData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $format,
        public readonly string $status,
        public readonly ?string $fileName,
        public readonly int $rowsCount,
        public readonly ?string $errorMessage,
        public readonly ?string $createdAt,
        public readonly ?string $finishedAt,
        public readonly ?string $downloadUrl,
    ) {}

    public static function fromModel(Export $export): self
    {
        return new self(
            id: $export->id,
            format: $export->format->value,
            status: $export->status->value,
            fileName: $export->file_name,
            rowsCount: $export->rows_count,
            errorMessage: $export->error_message,
            createdAt: $export->created_at?->toIso8601String(),
            finishedAt: $export->finished_at?->toIso8601String(),
            downloadUrl: $export->status === ExportStatus::Completed
                ? "/api/v1/exports/{$export->id}/download"
                : null,
        );
    }
}
