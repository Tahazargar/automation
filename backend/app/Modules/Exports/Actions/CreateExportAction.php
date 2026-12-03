<?php

declare(strict_types=1);

namespace App\Modules\Exports\Actions;

use App\Models\User;
use App\Modules\Exports\Enums\ExportFormat;
use App\Modules\Exports\Enums\ExportStatus;
use App\Modules\Exports\Jobs\GenerateExportJob;
use App\Modules\Exports\Models\Export;

final class CreateExportAction
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function execute(User $user, ExportFormat $format, array $filters): Export
    {
        $export = Export::query()->create([
            'user_id' => $user->getKey(),
            'format' => $format,
            'status' => ExportStatus::Pending,
            'filters' => $filters,
            'rows_count' => 0,
        ]);

        GenerateExportJob::dispatch($export->id);

        return $export;
    }
}
