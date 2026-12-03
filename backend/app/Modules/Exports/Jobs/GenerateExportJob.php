<?php

declare(strict_types=1);

namespace App\Modules\Exports\Jobs;

use App\Modules\Exports\Enums\ExportStatus;
use App\Modules\Exports\Models\Export;
use App\Modules\Exports\Services\ResultExporter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

final class GenerateExportJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(public readonly int $exportId)
    {
        $this->onQueue((string) config('crawler.queues.exports'));
    }

    public function handle(ResultExporter $exporter): void
    {
        $export = Export::query()->find($this->exportId);

        if ($export === null || $export->status !== ExportStatus::Pending) {
            return;
        }

        $export->update([
            'status' => ExportStatus::Processing,
            'started_at' => now(),
        ]);

        $disk = Storage::disk('local');
        $relativePath = 'exports/'.Str::uuid()->toString().'.'.$export->format->extension();
        $disk->makeDirectory('exports');
        // Flysystem's private visibility creates 0700 dirs / 0600 files, which
        // the web (php-fpm) user cannot read when the queue worker runs as a
        // different user. Relax permissions so downloads always work.
        @chmod($disk->path('exports'), 0755);

        $fileName = sprintf(
            'results-%s-%d.%s',
            now()->format('Ymd-His'),
            $export->id,
            $export->format->extension(),
        );

        try {
            $rows = $exporter->export(
                $export->format,
                is_array($export->filters) ? $export->filters : [],
                $disk->path($relativePath),
            );

            $export->update([
                'status' => ExportStatus::Completed,
                'file_path' => $relativePath,
                'file_name' => $fileName,
                'rows_count' => $rows,
                'finished_at' => now(),
            ]);

            @chmod($disk->path($relativePath), 0644);
        } catch (Throwable $exception) {
            $export->update([
                'status' => ExportStatus::Failed,
                'error_message' => $exception->getMessage(),
                'finished_at' => now(),
            ]);

            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        $export = Export::query()->find($this->exportId);

        if ($export === null || $export->status->isFinished()) {
            return;
        }

        $export->update([
            'status' => ExportStatus::Failed,
            'error_message' => $exception?->getMessage(),
            'finished_at' => now(),
        ]);
    }
}
