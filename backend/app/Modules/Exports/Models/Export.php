<?php

declare(strict_types=1);

namespace App\Modules\Exports\Models;

use App\Modules\Exports\Enums\ExportFormat;
use App\Modules\Exports\Enums\ExportStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int|null $user_id
 * @property ExportFormat $format
 * @property ExportStatus $status
 * @property array<string, mixed>|null $filters
 * @property string|null $file_path
 * @property string|null $file_name
 * @property int $rows_count
 * @property string|null $error_message
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $finished_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'user_id',
    'format',
    'status',
    'filters',
    'file_path',
    'file_name',
    'rows_count',
    'error_message',
    'started_at',
    'finished_at',
])]
class Export extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'format' => ExportFormat::class,
            'status' => ExportStatus::class,
            'filters' => 'array',
            'started_at' => 'immutable_datetime',
            'finished_at' => 'immutable_datetime',
        ];
    }
}
